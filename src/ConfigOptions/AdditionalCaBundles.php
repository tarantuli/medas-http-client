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
 * Config option `http-client.additional-ca-bundles`: paths of PEM files with certificates to trust besides the usual
 * ones, such as that of a development machine. It's a list, or a string with commas, so it can come from an environment
 * variable. `RootBundleManager` adds them to the bundle it downloads.
 *
 * @cache A change only has effect when the bundle is built again, which can take a week. Delete `cacert.pem` from the
 *        bundle directory to have it built at the next request.
 */
#[Service]
readonly class AdditionalCaBundles implements ConfigOption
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
        return 'additional-ca-bundles';
    }

    public function description(): string
    {
        return 'A list of additional CA bundles to use in addition to the system default';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): array
    {
        return [];
    }
}
