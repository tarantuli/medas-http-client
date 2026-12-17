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

/**
 * The response to a `Request`, after any redirects.
 */
readonly class Response
{
    public function __construct(
        public int         $code,

        /** The body as the server sent it, but uncompressed. */
        public string      $rawBody,

        /**
         * The decoded body for JSON and forms, the text for every other type. JSON that isn't valid gives the text as
         * well, followed by the error.
         */
        public mixed       $body,

        /** The status line and headers as text. After a redirect, it's those of the last response. */
        public string      $header,

        /** What `curl_getinfo()` says about the request, such as how long it took. */
        #[ArrayShape(CurlTransferInfoShape::TRANSFER_INFO_SHAPE)]
        public array       $curlInfo,

        /** curl's log of the connection; null unless the request has `$debug` on. */
        public string|null $debugInformation = null,
    )
    {
    }
}
