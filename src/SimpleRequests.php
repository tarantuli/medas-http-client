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

use Medas\Core\Attributes\Service;

#[Service]
readonly class SimpleRequests
{
    public function __construct(
        private Interfaces\RequestController $requestController,
    )
    {
    }

    public function get(string $url, array $queryArguments = []): Response
    {
        $request = new Request($url);

        $request->queryArguments = $queryArguments;

        return $this->requestController->execute($request);
    }

    public function post(string $url, mixed $body, string $contentType = 'application/json'): Response
    {
        $request = new Request($url, 'POST');

        $request->body = new Body($body, $contentType);

        return $this->requestController->execute($request);
    }

    public function put(string $url, mixed $body, string $contentType = 'application/json'): Response
    {
        $request = new Request($url, 'PUT');

        $request->body = new Body($body, $contentType);

        return $this->requestController->execute($request);
    }

    public function patch(string $url, mixed $body, string $contentType = 'application/json'): Response
    {
        $request = new Request($url, 'PATCH');

        $request->body = new Body($body, $contentType);

        return $this->requestController->execute($request);
    }

    public function delete(string $url, array $queryArguments = []): Response
    {
        $request = new Request($url, 'DELETE');

        $request->queryArguments = $queryArguments;

        return $this->requestController->execute($request);
    }
}
