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

use Medas\Core\{
    Attributes\ConfigValue,
    Attributes\Service,
    Exceptions\FailedToReadContent,
    Interfaces\DirectoryCreator
};

/**
 * Provides the file with the certificate authorities to trust, because PHP on Windows has none. It downloads the list
 * that the makers of curl publish, adds the configured bundles, and stores the result as `cacert.pem`.
 *
 * @cache For a week. When it can't be downloaded again, the old file stays in use for another week.
 * @see ConfigOptions\AdditionalCaBundles
 */
#[Service]
readonly class RootBundleManager
{
    /** @var string[] */
    private array $additionalCaBundles;

    public function __construct(
        #[ConfigValue(ConfigOptions\RootBundleDirectory::class)]
        private string   $directory,

        #[ConfigValue(ConfigOptions\RootBundleSource::class)]
        private string   $source,
        DirectoryCreator $directoryCreator,

        #[ConfigValue(ConfigOptions\AdditionalCaBundles::class)]
        array|string     $additionalCaBundles,
    )
    {
        $this->additionalCaBundles = array_filter(
            is_array($additionalCaBundles)
            ? $additionalCaBundles
            : explode(',', $additionalCaBundles)
        );

        $directoryCreator->create($this->directory);
    }

    /**
     * Returns the absolute path of the bundle, and downloads it first when there's none or when it's more than a week
     * old.
     *
     * @throws @class(Medas\HttpClient\Exceptions\FailedToReadCacertSource) When it can't be downloaded and there's no
     *         old one.
     * @throws @class(Medas\HttpClient\Exceptions\CannotWriteToCacertPem) When the directory doesn't exist or isn't
     *         writable.
     * @throws @class(Medas\Core\Exceptions\FailedToReadContent) When one of the additional bundles can't be read.
     */
    public function path(): string
    {
        if (false === $directory = realpath($this->directory)) {
            throw new Exceptions\CannotWriteToCacertPem($this->directory);
        }

        $path = $directory . '/cacert.pem';
        $needsRefresh = !file_exists($path) || filemtime($path) < time() - 7 * 24 * 60 * 60;

        if ($needsRefresh) {
            $contents = $this->getContents();

            if ($contents === false) {
                if (!file_exists($path)) {
                    throw new Exceptions\FailedToReadCacertSource($this->source);
                }

                // File exists, but refresh failed — keep the old one silently
                // Touch the file to make sure it's not checked again on the next request
                touch($path);
            }
            else {
                $this->write($path, $contents);
            }
        }

        return $path;
    }

    private function write(string $path, string $contents): void
    {
        // Another process may be reading the file, so it's replaced in one go
        $temporaryPath = $path . '.' . bin2hex(random_bytes(4));

        if (@file_put_contents($temporaryPath, $contents) !== strlen($contents)) {
            @unlink($temporaryPath);

            throw new Exceptions\CannotWriteToCacertPem($this->directory);
        }

        if (@rename($temporaryPath, $path)) {
            return;
        }

        @unlink($temporaryPath);

        // Windows refuses to replace a file that's in use. The old one will do until the next attempt.
        if (!file_exists($path)) {
            throw new Exceptions\CannotWriteToCacertPem($this->directory);
        }
    }

    private function getContents(): string|false
    {
        // Without the @, a failed download would be thrown as an exception, also when there's an older file to use
        $sourceContent = @file_get_contents($this->source);

        if ($sourceContent === false) {
            return false;
        }

        foreach ($this->additionalCaBundles as $additionalCaBundle) {
            $additionalContent = @file_get_contents($additionalCaBundle);

            if ($additionalContent === false) {
                throw new FailedToReadContent($additionalCaBundle, 'unknown error');
            }

            // A bundle may lack a newline at its end, and the next certificate has to start on a line of its own
            $sourceContent = rtrim($sourceContent) . "\n\n" . $additionalContent;
        }

        return $sourceContent;
    }
}
