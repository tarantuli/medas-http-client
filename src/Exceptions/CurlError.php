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

class CurlError extends BaseException
{
    public function __construct(
        public readonly int $errorNumber,
        string              $message,
        string|null         $debugInformation = null,
    )
    {
        parent::__construct(
            $errorNumber,
            $message,
            $debugInformation ? "\n\nDebug information:\n" . $debugInformation : ''
        );
    }

    public function pattern(): string
    {
        return 'cURL error: [%s] %s%s';
    }

    public function isTimeout(): bool
    {
        return $this->errorNumber === CURLE_OPERATION_TIMEDOUT;
    }
}
