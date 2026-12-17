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

use JetBrains\PhpStorm\ArrayShape;
use Medas\Core\Attributes\Service;

/**
 * Makes a `Response` of what curl returns.
 */
#[Service]
readonly class ResponseController
{
    public function __construct(
        private BodyHandler $bodyHandler,
    )
    {
    }

    /**
     * A body that can't be decoded doesn't throw: the server did answer, and the code and raw body may be all that's
     * needed.
     *
     * @param string $response The headers and the body together, as `curl_exec()` returns them with `CURLOPT_HEADER`.
     * @param array<string, mixed> $info From `curl_getinfo()`.
     */
    public function create(
        string      $response,

        #[ArrayShape(CurlTransferInfoShape::TRANSFER_INFO_SHAPE)]
        array       $info,
        string|null $debugInformation = null,
    ): Response
    {
        $responseCode = $info['http_code'];
        $header = $this->determineHeader($response, $info['header_size']);
        $rawBody = substr($response, $info['header_size']);

        try {
            $body = $this->bodyHandler->parseString($rawBody, $info['content_type']);
        }
        catch (\Throwable $e) {
            $body = sprintf(
                "%s\n\nFailed to parse body as content mimetype %s: %s\n",
                $rawBody,
                $info['content_type'],
                $e->getMessage()
            );
        }

        return new Response($responseCode, $rawBody, $body, $header, $info, $debugInformation);
    }

    private function determineHeader(string $response, $headerSize): string
    {
        $allHeaders = substr($response, 0, $headerSize);

        // Split on blank lines, take the last block
        $headerBlocks = preg_split('/\r\n\r\n/', rtrim($allHeaders, "\r\n"));

        return end($headerBlocks);
    }
}
