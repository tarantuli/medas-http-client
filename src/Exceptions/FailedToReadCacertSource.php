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

class FailedToReadCacertSource extends BaseException
{
    public function __construct(string $source)
    {
        parent::__construct($source);
    }

    public function pattern(): string
    {
        return 'Failed to read cacert source "%s"';
    }
}
