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
 * Writes the headers of a `Request` as the lines that curl takes.
 */
#[Service]
readonly class HeaderHandler
{
    /**
     * @param array<string, string> $values Values by name.
     * @return string[] Lines like `Accept: application/json`.
     */
    public function compile(array $values): array
    {
        $header = [];

        foreach ($values as $name => $value) {
            $header[] = sprintf('%s: %s', $name, $value);
        }

        return $header;
    }
}
