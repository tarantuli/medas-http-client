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

use Medas\Core\Attributes\Service;

/**
 * Writes the cookies of a `Request` as the value of a `Cookie` header.
 */
#[Service]
readonly class CookieHandler
{
    /**
     * @param array<string, string> $cookies Values by name. They're used as they are: encode a value that may have a
     *                                       `;` or a line break in it.
     */
    public function toString(array $cookies): string
    {
        $string = '';

        foreach ($cookies as $key => $value) {
            $string .= $key . '=' . $value . '; ';
        }

        return substr($string, 0, -2);
    }
}
