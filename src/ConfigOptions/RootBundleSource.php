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
 * Config option `http-client.root-bundle-source`: where `RootBundleManager` gets the CA bundle. It can be a URL, or the
 * path of a file for a server that can't reach the internet.
 */
#[Service]
readonly class RootBundleSource implements ConfigOption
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
        return 'root-bundle-source';
    }

    public function description(): string
    {
        return 'The URL where the root bundle can be downloaded from';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): string
    {
        return 'https://curl.haxx.se/ca/cacert.pem';
    }
}
