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
 * Config option `http-client.default-connection-timeout`: how many milliseconds `RequestController` waits for a
 * connection, for a request that doesn't say so itself. With `0`, the default, it's curl's own limit of 5 minutes.
 */
#[Service]
readonly class DefaultConnectionTimeout implements ConfigOption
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
        return 'default-connection-timeout';
    }

    public function description(): string
    {
        return 'Default connection timeout in milliseconds. Applied when a Request does not specify its own connectionTimeout. Use 0 for no limit';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): int
    {
        return 0;
    }
}
