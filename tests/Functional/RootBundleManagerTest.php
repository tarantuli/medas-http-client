<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\HttpClientTest\Functional;

use Medas\Core\Exceptions\FailedToReadContent;
use Medas\HttpClient\{Exceptions\FailedToReadCacertSource, RootBundleManager};
use Medas\HttpClientTest\MockUps\NativeDirectoryCreator;
use PHPUnit\Framework\TestCase;

class RootBundleManagerTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/medas-root-bundle-' . bin2hex(random_bytes(4));

        mkdir($this->directory);
        file_put_contents($this->directory . '/source', 'SOURCE');
        file_put_contents($this->directory . '/additional', "ADDITIONAL\n");

        // As the error policies of medas do
        set_error_handler(static function (int $severity, string $message): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new \ErrorException($message, 0, $severity);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();

        array_map(unlink(...), glob($this->directory . '/*'));
        rmdir($this->directory);
    }

    public function testBundlesAreCombined(): void
    {
        $path = $this->manager('source', $this->directory . '/additional')->path();

        self::assertSame("SOURCE\n\nADDITIONAL\n", file_get_contents($path));
        self::assertCount(3, glob($this->directory . '/*'));
    }

    public function testFreshBundleIsKept(): void
    {
        file_put_contents($this->directory . '/cacert.pem', 'OLD');

        self::assertSame('OLD', file_get_contents($this->manager('source')->path()));
    }

    public function testOldBundleIsReplaced(): void
    {
        $this->createOldBundle();

        self::assertSame('SOURCE', file_get_contents($this->manager('source')->path()));
    }

    public function testOldBundleIsKeptWhenTheSourceCannotBeRead(): void
    {
        $this->createOldBundle();

        $path = $this->manager('missing')->path();

        clearstatcache();

        self::assertSame('OLD', file_get_contents($path));
        self::assertGreaterThan(time() - 60, filemtime($path));
    }

    public function testMissingSourceWithoutABundle(): void
    {
        $this->expectException(FailedToReadCacertSource::class);

        $this->manager('missing')->path();
    }

    public function testMissingAdditionalBundle(): void
    {
        $this->expectException(FailedToReadContent::class);

        $this->manager('source', $this->directory . '/missing')->path();
    }

    private function createOldBundle(): void
    {
        file_put_contents($this->directory . '/cacert.pem', 'OLD');
        touch($this->directory . '/cacert.pem', time() - 8 * 24 * 60 * 60);
    }

    private function manager(string $source, string $additionalCaBundles = ''): RootBundleManager
    {
        return new RootBundleManager(
            $this->directory,
            $this->directory . '/' . $source,
            new NativeDirectoryCreator(),
            $additionalCaBundles
        );
    }
}
