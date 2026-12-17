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

readonly class Response
{
    public function __construct(
        public int         $code,
        public string      $rawBody,
        public mixed       $body,
        public string      $header,

        #[ArrayShape(CurlTransferInfoShape::TRANSFER_INFO_SHAPE)]
        public array       $curlInfo,
        public string|null $debugInformation = null,
    )
    {
    }
}
