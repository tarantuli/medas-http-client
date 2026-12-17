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

/**
 * An outgoing HTTP request, for `RequestController`. Create it with a URL and a method, and set the other properties as
 * needed.
 *
 * @see SimpleRequests For a request that only needs a URL and a body.
 */
class Request
{
    /** @var array<string, mixed> Added to the URL, after those it already has. */
    public array $queryArguments = [];

    /** @var array<string, string> Values by name. */
    public array $headers = [];

    /** @var array<string, string> Values by name, sent along with those from the cookie jar. */
    public array $cookies = [];
    public Body|null $body = null;

    /** In milliseconds; null for the configured default. */
    public int|null $connectionTimeout = null;

    /** In milliseconds, connecting included; null for the configured default. */
    public int|null $totalRequestTimeout = null;

    /** When false, a 4xx response is returned as any other, instead of thrown as a `BadRequest`. */
    public bool $throwExceptionOn4xx = true;

    /** When false, a 5xx response is returned as any other, instead of thrown as an `InternalServerError`. */
    public bool $throwExceptionOn5xx = true;

    /**
     * Turn it off when the certificate authority publishes no revocation information, as is usual for one of your own.
     * It only makes a difference on Windows, where the check fails if that information can't be found.
     */
    public bool $enableCertificateRevocationCheck = true;

    /**
     * Adds curl's log of the connection to the response, or to the message of the `CurlError`. The log has all headers
     * of the request, so also an `Authorization` header.
     */
    public bool $debug = false;

    public function __construct(
        public string $url,
        public string $method = 'GET',
    )
    {
    }
}
