<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClientTest\Functional;

use Medas\HttpClient\{
    Body,
    BodyHandler,
    CookieHandler,
    Exceptions\BadRequest,
    Exceptions\CurlError,
    Exceptions\InternalServerError,
    HeaderHandler,
    Request,
    RequestController,
    Response,
    ResponseController,
    RootBundleManager,
    SimpleRequests
};
use Medas\HttpClientTest\MockUps\{NativeDirectoryCreator, TestServer};
use Medas\Json\JsonEncoder;
use PHPUnit\Framework\TestCase;

class RequestControllerTest extends TestCase
{
    private static TestServer $server;
    private static string $directory;
    private RequestController $requestController;

    public static function setUpBeforeClass(): void
    {
        self::$server = new TestServer();
        self::$directory = sys_get_temp_dir() . '/medas-http-client-' . bin2hex(random_bytes(4));

        mkdir(self::$directory);

        // No request in these tests uses TLS, so an empty bundle that's fresh is enough to prevent a download
        touch(self::$directory . '/cacert.pem');
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();

        unlink(self::$directory . '/cacert.pem');
        rmdir(self::$directory);
    }

    protected function setUp(): void
    {
        $bodyHandler = new BodyHandler(service(JsonEncoder::class));

        $this->requestController = new RequestController(
            $bodyHandler,
            new CookieHandler(),
            new HeaderHandler(),
            new ResponseController($bodyHandler),
            0,
            0,
            new RootBundleManager(self::$directory, 'not used', new NativeDirectoryCreator(), []),
            // An empty file name keeps cookies in memory only
            ''
        );
    }

    public function testGetHasNoBodyHeadersAndNoCookieHeader(): void
    {
        $received = $this->execute('/echo')->body;

        self::assertSame('GET', $received['method']);
        self::assertArrayNotHasKey('content-type', $received['headers']);
        self::assertArrayNotHasKey('content-length', $received['headers']);
        self::assertArrayNotHasKey('cookie', $received['headers']);
    }

    public function testNothingOfARequestIsLeftInTheNext(): void
    {
        $request = new Request(self::$server->url . '/echo', 'POST');

        $request->body = new Body(['a' => 1], 'application/json');
        $request->cookies = ['session' => 'abc'];
        $request->headers = ['X-Test' => 'yes'];

        $received = $this->requestController->execute($request)->body;

        self::assertSame('POST', $received['method']);
        self::assertSame('{"a":1}', $received['body']);
        self::assertSame('application/json', $received['headers']['content-type']);
        self::assertSame('session=abc', $received['headers']['cookie']);

        $received = $this->execute('/echo')->body;

        self::assertSame('GET', $received['method']);
        self::assertSame('', $received['body']);
        self::assertArrayNotHasKey('content-type', $received['headers']);
        self::assertArrayNotHasKey('cookie', $received['headers']);
        self::assertArrayNotHasKey('x-test', $received['headers']);
    }

    public function testOtherMethods(): void
    {
        foreach (['PUT', 'PATCH', 'DELETE', 'GET'] as $method) {
            $request = new Request(self::$server->url . '/echo', $method);

            $request->body = new Body('text', 'text/plain');

            $received = $this->requestController->execute($request)->body;

            self::assertSame($method, $received['method']);
            self::assertSame('text', $received['body']);
        }

        self::assertSame('DELETE', $this->execute('/echo', 'delete')->body['method']);
    }

    public function testPostWithoutBodySaysItIsEmpty(): void
    {
        $received = $this->execute('/echo', 'POST')->body;

        self::assertSame('POST', $received['method']);
        self::assertSame('0', $received['headers']['content-length']);
        self::assertArrayNotHasKey('content-type', $received['headers']);
    }

    public function testHead(): void
    {
        $response = $this->execute('/echo', 'HEAD');

        self::assertSame(200, $response->code);
        self::assertSame('', $response->rawBody);
        self::assertNull($response->body);
    }

    public function testContentTypeOfTheBodyWins(): void
    {
        $request = new Request(self::$server->url . '/echo', 'POST');

        $request->headers = ['content-type' => 'text/plain'];
        $request->body = new Body([], 'application/json');

        $received = $this->requestController->execute($request)->body;

        self::assertSame('application/json', $received['headers']['content-type']);
        self::assertSame(['content-type' => 'text/plain'], $request->headers);
    }

    public function testQueryArgumentsAreAddedToThoseInTheUrl(): void
    {
        $request = new Request(self::$server->url . '/echo?a=1');

        $request->queryArguments = ['b' => 'x y'];

        self::assertSame('/echo?a=1&b=x+y', $this->requestController->execute($request)->body['uri']);
    }

    public function testPostContinuesAsGetAfterA303(): void
    {
        $request = new Request(self::$server->url . '/redirect', 'POST');

        $request->body = new Body(['a' => 1], 'application/json');

        $response = $this->requestController->execute($request);

        self::assertSame('GET', $response->body['method']);
        self::assertStringStartsWith('HTTP/1.1 200', $response->header);
    }

    public function testCookiesFromTheServerAreSentAlongWithThoseOfTheRequest(): void
    {
        $this->execute('/set-cookie');

        self::assertSame('fromServer=1', $this->execute('/echo')->body['headers']['cookie']);

        $request = new Request(self::$server->url . '/echo');

        $request->cookies = ['own' => '2'];

        $cookies = $this->requestController->execute($request)->body['headers']['cookie'];

        self::assertStringContainsString('fromServer=1', $cookies);
        self::assertStringContainsString('own=2', $cookies);
    }

    public function testContentTypeIsCaseInsensitive(): void
    {
        $response = $this->execute('/content?' . http_build_query([
            'type' => 'Application/JSON ; charset=utf-8',
            'content' => '[1]',
        ]));

        self::assertSame([1], $response->body);
    }

    public function testInvalidJsonGivesTheRawTextWithTheError(): void
    {
        $response = $this->execute('/content?type=application/json&content={nope');

        self::assertSame('{nope', $response->rawBody);
        self::assertStringStartsWith('{nope', $response->body);
        self::assertStringContainsString('Failed to parse body', $response->body);
    }

    public function testExceptionsHaveTheResponse(): void
    {
        try {
            $this->execute('/status?code=404');

            self::fail('Expected a BadRequest');
        }
        catch (BadRequest $exception) {
            self::assertSame(404, $exception->response->code);
            self::assertSame(['reason' => 'because'], $exception->response->body);
        }

        $this->expectException(InternalServerError::class);

        $this->execute('/status?code=503');
    }

    public function testExceptionsCanBeTurnedOff(): void
    {
        $request = new Request(self::$server->url . '/status?code=404');

        $request->throwExceptionOn4xx = false;

        self::assertSame(404, $this->requestController->execute($request)->code);
    }

    public function testDebugInformation(): void
    {
        $request = new Request(self::$server->url . '/echo');

        $request->debug = true;

        self::assertStringContainsString('GET /echo', $this->requestController->execute($request)->debugInformation);

        $response = $this->execute('/echo');

        self::assertNull($response->debugInformation);
        self::assertStringStartsWith('GET /echo', $response->curlInfo['request_header']);
    }

    public function testRequestAfterAFailedDebugRequest(): void
    {
        $request = new Request('http://127.0.0.1:1/');

        $request->debug = true;

        try {
            $this->requestController->execute($request);

            self::fail('Expected a CurlError');
        }
        catch (CurlError $exception) {
            self::assertFalse($exception->isTimeout());
            self::assertStringContainsString('Debug information:', $exception->getMessage());
        }

        self::assertSame(200, $this->execute('/echo')->code);
    }

    public function testTimeout(): void
    {
        $request = new Request(self::$server->url . '/slow');

        $request->totalRequestTimeout = 200;

        try {
            $this->requestController->execute($request);

            self::fail('Expected a CurlError');
        }
        catch (CurlError $exception) {
            self::assertTrue($exception->isTimeout());
            self::assertStringNotContainsString('"', $exception->getMessage());
        }
    }

    public function testSimpleRequests(): void
    {
        $simpleRequests = new SimpleRequests($this->requestController);

        $received = $simpleRequests->patch(self::$server->url . '/echo', ['a' => 1])->body;

        self::assertSame('PATCH', $received['method']);
        self::assertSame('{"a":1}', $received['body']);

        self::assertSame('/echo?a=1', $simpleRequests->get(self::$server->url . '/echo', ['a' => 1])->body['uri']);
    }

    private function execute(string $path, string $method = 'GET'): Response
    {
        return $this->requestController->execute(new Request(self::$server->url . $path, $method));
    }
}
