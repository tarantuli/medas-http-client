<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

// The router script of the server that the tests send their requests to; see TestServer

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($path) {
    case '/redirect':
        header('Location: /echo', response_code: 303);

        return;

    case '/status':
        http_response_code((int) $_GET['code']);
        header('Content-Type: application/json');

        echo '{"reason":"because"}';

        return;

    case '/content':
        header('Content-Type: ' . $_GET['type']);

        echo $_GET['content'];

        return;

    case '/slow':
        sleep(2);

        return;

    case '/set-cookie':
        setcookie('fromServer', '1');

        return;
}

header('Content-Type: application/json');

echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headers' => array_change_key_case(getallheaders()),
    'body' => file_get_contents('php://input'),
]);
