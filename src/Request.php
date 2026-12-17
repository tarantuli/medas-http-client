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

class Request
{
    public array $queryArguments = [];
    public array $headers = [];
    public array $cookies = [];
    public Body|null $body = null;
    public int|null /** milliseconds */ $connectionTimeout = null;
    public int|null /** milliseconds */ $totalRequestTimeout = null;
    public bool $throwExceptionOn4xx = true;
    public bool $throwExceptionOn5xx = true;
    public bool $enableCertificateRevocationCheck = true;
    public bool $debug = false;

    public function __construct(
        public string $url,
        public string $method = 'GET',
    )
    {
    }
}
