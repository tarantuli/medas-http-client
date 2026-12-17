<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClient;

use Medas\Core\Attributes\{ConfigValue, Entrypoint, Service};

/**
 * Sends requests with curl. Depend on the interface, so it can be replaced in tests.
 *
 * Redirects are followed. A `POST` continues as a `GET` after a 301, 302 or 303, as in a browser; other methods are
 * repeated as they were.
 *
 * @state Uses one curl handle for all requests, so connections to the same server are reused, and cookies from a server
 *        are sent with later requests when there's a cookie jar.
 * @sideEffect Creating it downloads the CA bundle when there's none, or one of more than a week old.
 * @see RootBundleManager
 */
#[Service, Entrypoint]
readonly class RequestController implements Interfaces\RequestController
{
    // Sent with a Content-Length of 0 when there's no body, because some servers refuse them without one
    private const array METHODS_WITH_BODY = ['POST', 'PUT', 'PATCH'];

    private \CurlHandle $handle;

    public function __construct(
        private BodyHandler        $bodyHandler,
        private CookieHandler      $cookieHandler,
        private HeaderHandler      $headerHandler,
        private ResponseController $responseController,

        #[ConfigValue(ConfigOptions\DefaultConnectionTimeout::class)]
        private int                $defaultConnectionTimeout,

        #[ConfigValue(ConfigOptions\DefaultTotalRequestTimeout::class)]
        private int                $defaultTotalRequestTimeout,
        RootBundleManager          $rootBundleManager,

        #[ConfigValue(ConfigOptions\CookieJarFile::class)]
        string|null                $cookieJarFile,
    )
    {
        $this->handle = curl_init();

        curl_setopt($this->handle, CURLOPT_HEADER, true);
        curl_setopt($this->handle, CURLINFO_HEADER_OUT, true);
        curl_setopt($this->handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($this->handle, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($this->handle, CURLOPT_ENCODING, '');

        // SSL
        curl_setopt($this->handle, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($this->handle, CURLOPT_SSL_VERIFYHOST, 2);

        if ($cookieJarFile !== null) {
            curl_setopt($this->handle, CURLOPT_COOKIEFILE, $cookieJarFile);
            curl_setopt($this->handle, CURLOPT_COOKIEJAR, $cookieJarFile);
        }

        curl_setopt($this->handle, CURLOPT_CAINFO, $rootBundleManager->path());
    }

    public function execute(Request $request): Response
    {
        $this->setMethodAndBody($request);
        $this->setUrl($request);
        $this->setHeader($request);
        $this->setCookies($request);
        $this->setTimeouts($request);
        $this->setOptions($request);

        $response = $request->debug
            ? $this->fetchWithDebugInformation()
            : $this->fetch();

        $this->checkForErrors($request, $response);

        return $response;
    }

    private function setMethodAndBody(Request $request): void
    {
        $method = strtoupper($request->method);

        // Undoes the method and body of the previous request
        curl_setopt($this->handle, CURLOPT_HTTPGET, true);

        if ($method === 'HEAD') {
            // Without this, curl waits for the body that the Content-Length header announces
            curl_setopt($this->handle, CURLOPT_NOBODY, true);
        }
        elseif ($request->body !== null || in_array($method, self::METHODS_WITH_BODY, true)) {
            curl_setopt($this->handle, CURLOPT_POST, true);

            curl_setopt(
                $this->handle,
                CURLOPT_POSTFIELDS,
                $request->body === null ? '' : $this->bodyHandler->toString($request->body)
            );
        }

        // A custom method is repeated after every redirect, so the methods curl knows itself aren't set as one. That
        // way a POST that's redirected to its result, with a 303, continues as a GET.
        $isCustomMethod = match ($method) {
            'HEAD', 'POST' => false,
            'GET' => $request->body !== null,
            default => true,
        };

        curl_setopt($this->handle, CURLOPT_CUSTOMREQUEST, $isCustomMethod ? $method : null);
    }

    private function setUrl(Request $request): void
    {
        $url = $request->url;

        if ($request->queryArguments) {
            $url .= (str_contains($url, '?') ? '&' : '?')
                . http_build_query($request->queryArguments);
        }

        curl_setopt($this->handle, CURLOPT_URL, $url);
    }

    private function setHeader(Request $request): void
    {
        $headers = $request->headers;

        if ($request->body?->type) {
            $headers = array_filter(
                $headers,
                static fn(string $name): bool => strcasecmp($name, 'Content-Type') !== 0,
                ARRAY_FILTER_USE_KEY
            );

            $headers['Content-Type'] = $request->body->type;
        }

        $lines = $this->headerHandler->compile($headers);

        // curl leaves out a header that has a name but no value
        if ($request->body === null && !$this->hasHeader($headers, 'Content-Type')) {
            $lines[] = 'Content-Type:';
        }

        if (!$request->cookies && !$this->hasHeader($headers, 'Cookie')) {
            $lines[] = 'Cookie:';
        }

        curl_setopt($this->handle, CURLOPT_HTTPHEADER, $lines);
    }

    private function hasHeader(array $headers, string $name): bool
    {
        return in_array(strtolower($name), array_map(strtolower(...), array_keys($headers)), true);
    }

    private function setCookies(Request $request): void
    {
        curl_setopt(
            $this->handle,
            CURLOPT_COOKIE,
            $this->cookieHandler->toString($request->cookies)
        );
    }

    private function setTimeouts(Request $request): void
    {
        curl_setopt(
            $this->handle,
            CURLOPT_CONNECTTIMEOUT_MS,
            $request->connectionTimeout ?? $this->defaultConnectionTimeout
        );

        curl_setopt(
            $this->handle,
            CURLOPT_TIMEOUT_MS,
            $request->totalRequestTimeout ?? $this->defaultTotalRequestTimeout
        );
    }

    private function setOptions(Request $request): void
    {
        $value = $request->enableCertificateRevocationCheck ? 0 : CURLSSLOPT_NO_REVOKE;

        curl_setopt($this->handle, CURLOPT_SSL_OPTIONS, $value);
    }

    private function fetchWithDebugInformation(): Response
    {
        $verboseFile = tmpfile();

        if ($verboseFile === false) {
            return $this->fetch();
        }

        // PHP gets the request header from curl's debug output, so with this on, nothing would reach the file
        curl_setopt($this->handle, CURLINFO_HEADER_OUT, false);
        curl_setopt($this->handle, CURLOPT_VERBOSE, true);
        curl_setopt($this->handle, CURLOPT_STDERR, $verboseFile);

        try {
            return $this->fetch($verboseFile);
        }
        finally {
            curl_setopt($this->handle, CURLOPT_VERBOSE, false);
            curl_setopt($this->handle, CURLINFO_HEADER_OUT, true);

            // Otherwise curl still has the closed file at the next request, and PHP gives a warning about that
            curl_setopt($this->handle, CURLOPT_STDERR, fopen('php://stderr', 'wb'));

            // tmpfile() deletes the file automatically on close
            fclose($verboseFile);
        }
    }

    /**
     * @param resource|null $verboseFile
     */
    private function fetch(mixed $verboseFile = null): Response
    {
        $response = curl_exec($this->handle);
        $debugInformation = null;

        if ($verboseFile !== null) {
            fflush($verboseFile);

            rewind($verboseFile);

            $debugInformation = stream_get_contents($verboseFile);
        }

        if ($response === false) {
            throw new Exceptions\CurlError(
                curl_errno($this->handle),
                curl_error($this->handle),
                $debugInformation
            );
        }

        $info = curl_getinfo($this->handle);

        return $this->responseController->create($response, $info, $debugInformation);
    }

    private function checkForErrors(Request $request, Response $response): void
    {
        if ($request->throwExceptionOn4xx && $response->code >= 400 && $response->code <= 499) {
            throw new Exceptions\BadRequest($response);
        }

        if ($request->throwExceptionOn5xx && $response->code >= 500 && $response->code <= 599) {
            throw new Exceptions\InternalServerError($response);
        }
    }
}
