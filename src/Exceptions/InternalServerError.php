<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClient\Exceptions;

use Medas\Core\Exceptions\BaseException;
use Medas\HttpClient\{Response, ResponseCodes};

class InternalServerError extends BaseException
{
    public function __construct(
        public readonly Response $response,
    )
    {
        parent::__construct(
            $response->code,
            ResponseCodes::RESPONSE_TEXTS[$response->code] ?? 'Unknown error code',
            $response->body
        );
    }

    public function pattern(): string
    {
        return '%s %s: %s';
    }
}
