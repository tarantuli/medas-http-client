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
use Medas\Json\JsonEncoder;

/**
 * Converts bodies between PHP values and text, by their content type: JSON (`application/json` and `text/json`) and
 * forms (`application/x-www-form-urlencoded`). Upper and lower case don't matter in the type, nor does anything after a
 * `;`.
 *
 * @notFor Types like `application/problem+json` or `application/ld+json`: those are treated as ordinary text.
 */
#[Service]
readonly class BodyHandler
{
    public function __construct(
        private JsonEncoder $jsonEncoder,
    )
    {
    }

    /**
     * Returns a string content as it is, and encodes everything else as the type of the body says.
     *
     * @throws @class(Medas\HttpClient\Exceptions\ContentTypeCannotBeNull) When the content isn't a string and has no
     *         type.
     * @throws @class(Medas\HttpClient\Exceptions\ContentTypeNotImplemented) When the content isn't a string and its
     *         type is neither JSON nor a form.
     */
    public function toString(Body $body): string
    {
        if (is_string($body->content)) {
            return $body->content;
        }

        if ($body->type === null) {
            throw new Exceptions\ContentTypeCannotBeNull();
        }

        $contentType = $this->normalizeType($body->type);

        switch ($contentType) {
            case 'application/x-www-form-urlencoded':
                return http_build_query($body->content);

            case 'text/json':
            case 'application/json':
                return $this->jsonEncoder->encode($body->content);
        }

        throw new Exceptions\ContentTypeNotImplemented($contentType);
    }

    /**
     * Decodes JSON and forms to an array or scalar, and returns every other type, or a body without one, as it is.
     *
     * @throws @class(JsonException) When the body should be JSON but isn't valid.
     */
    public function parseString(string $rawBody, string|null $contentType): mixed
    {
        switch ($this->normalizeType($contentType)) {
            case 'application/json':
            case 'text/json':
                // As in the response to a HEAD request, or a 204
                if ($rawBody === '') {
                    return null;
                }

                return $this->jsonEncoder->decode($rawBody);

            case 'application/x-www-form-urlencoded':
                parse_str($rawBody, $body);

                return $body;

            default:
                return $rawBody;
        }
    }

    private function normalizeType(string|null $contentType): string|null
    {
        if ($contentType === null) {
            return null;
        }

        if (false !== $pos = strpos($contentType, ';')) {
            $contentType = substr($contentType, 0, $pos);
        }

        return strtolower(trim($contentType));
    }
}
