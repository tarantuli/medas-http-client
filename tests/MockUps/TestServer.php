<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClientTest\MockUps;

/**
 * PHP's built-in web server, running `server.php` on a free port.
 */
class TestServer
{
    public readonly string $url;

    /** @var resource */
    private mixed $process;

    public function __construct()
    {
        $address = $this->freeAddress();

        $this->url = 'http://' . $address;

        $this->process = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/server.php'],
            [['file', $this->nullDevice(), 'r'], ['file', $this->nullDevice(), 'w'], ['file', $this->nullDevice(), 'w']],
            $pipes
        );

        $this->waitUntilReady($address);
    }

    public function stop(): void
    {
        proc_terminate($this->process);
        proc_close($this->process);
    }

    private function freeAddress(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);

        fclose($socket);

        return $address;
    }

    private function waitUntilReady(string $address): void
    {
        for ($attempt = 0; $attempt < 100; ++$attempt) {
            $connection = @stream_socket_client('tcp://' . $address, timeout: 1);

            if ($connection !== false) {
                fclose($connection);

                return;
            }

            usleep(50_000);
        }

        $this->stop();

        throw new \RuntimeException('The test server did not start on ' . $address);
    }

    private function nullDevice(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    }
}
