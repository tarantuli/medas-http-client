<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClientTest\MockUps;

use Medas\Core\Interfaces\DirectoryCreator;

readonly class NativeDirectoryCreator implements DirectoryCreator
{
    public function create(string $path): void
    {
        if (!is_dir($path)) {
            mkdir($path, recursive: true);
        }
    }
}
