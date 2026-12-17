<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClient\Interfaces;

use Medas\HttpClient\{Request, Response};

/**
 * Executes an outgoing HTTP request and returns the response. Consumers depend on
 * this rather than the concrete curl-based RequestController so the transport can
 * be swapped - e.g. a recording stub in tests, so outgoing calls never leave the
 * process.
 */
interface RequestController
{
    /**
     * @throws @class(Medas\HttpClient\Exceptions\BadRequest) For a 4xx response, unless the request has that turned
     *         off.
     * @throws @class(Medas\HttpClient\Exceptions\InternalServerError) For a 5xx response, unless the request has that
     *         turned off.
     * @throws @class(Medas\HttpClient\Exceptions\CurlError) When there's no response, for instance because of a
     *         timeout.
     */
    public function execute(Request $request): Response;
}
