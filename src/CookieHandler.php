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

#[Service]
readonly class CookieHandler
{
    public function toString(array $cookies): string
    {
        $string = '';

        foreach ($cookies as $key => $value) {
            $string .= $key . '=' . $value . '; ';
        }

        return substr($string, 0, -2);
    }
}
