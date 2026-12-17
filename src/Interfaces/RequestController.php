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
    public function execute(Request $request): Response;
}
