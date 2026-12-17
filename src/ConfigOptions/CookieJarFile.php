<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClient\ConfigOptions;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

/**
 * Config option `http-client.cookie-jar-file`: the file where `RequestController` keeps the cookies that servers set.
 * They are sent with later requests, also those of other processes. Without it, cookies from servers are ignored.
 *
 * @assumes The file is only written when the `RequestController` is destroyed, so normally at the end of the process.
 */
#[Service]
readonly class CookieJarFile implements ConfigOption
{
    public function __construct(
        private HttpClientConfigGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'cookie-jar-file';
    }

    public function description(): string
    {
        return 'The path to the file where cookies can be stored';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): null
    {
        return null;
    }
}
