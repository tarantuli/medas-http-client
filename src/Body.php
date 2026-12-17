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
 * The body of a `Request`. `BodyHandler` turns the content into text as its type says, so an array can be sent as JSON
 * or as a form.
 *
 * @example new Body(['name' => 'Ann'], 'application/json')
 */
readonly class Body
{
    public function __construct(
        /** A string is sent as it is, whatever the type. */
        public mixed       $content,

        /**
         * Sent as the `Content-Type` header, also when the request has one itself. It may only be null when the content
         * is a string; unless the request has the header, curl then says it's a form.
         */
        public string|null $type = null,
    )
    {
    }
}
