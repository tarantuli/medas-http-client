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

class ContentTypeNotImplemented extends BaseException
{
    public function __construct(string $contentType)
    {
        parent::__construct($contentType);
    }

    public function pattern(): string
    {
        return 'Casting content type %s to string is not implemented';
    }
}
