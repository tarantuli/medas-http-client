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
 * Config option `http-client.default-total-request-timeout`: how many milliseconds a request may take in total, for one
 * that doesn't say so itself. With `0`, the default, there's no limit, so a server that never answers keeps the process
 * waiting.
 */
#[Service]
readonly class DefaultTotalRequestTimeout implements ConfigOption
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
        return 'default-total-request-timeout';
    }

    public function description(): string
    {
        return 'Default total request timeout in milliseconds. Applied when a Request does not specify its own totalRequestTimeout. Use 0 for no limit';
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
