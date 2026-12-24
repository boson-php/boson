<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Loader;

use Boson\Component\Saucer\Exception\Environment\UnsupportedArchitectureException;
use Boson\Component\Saucer\Exception\Environment\UnsupportedOperatingSystemException;

/**
 * Location of the library file on the filesystem.
 *
 * ```
 * $locator = new LibraryLocator(Library::LinuxQtX64, __DIR__ . '/bin');
 *
 * echo $locator->pathname; // ".../bin/libboson-linux-qt-x86_64.so"
 * ```
 */
final class LibraryLocator implements \Stringable
{
    public const string DEFAULT_BIN_DIR = __DIR__ . '/../../bin';

    public const ?string DEFAULT_PHAR_DIR = null;

    /**
     * @var non-empty-string
     *
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         bundled library for the current operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         bundled library for the current CPU architecture
     */
    public string $name {
        get => ($this->library ?? Library::createFromGlobals())->value;
    }

    /**
     * @var non-empty-string
     */
    public string $directory {
        get {
            if (!\extension_loaded('phar')) {
                return $this->localDirectory;
            }

            $archive = \Phar::running(false);

            if ($archive === '') {
                return $this->localDirectory;
            }

            $directory = \dirname($archive);

            if ($this->pharDirectory !== null) {
                return $directory . '/' . $this->pharDirectory;
            }

            return $directory;
        }
    }

    /**
     * @var non-empty-string
     *
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         bundled library for the current operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         bundled library for the current CPU architecture
     */
    public string $pathname {
        get => $this->directory . '/' . $this->name;
    }

    public function __construct(
        /**
         * Build of the library, or {@see null} to detect
         * the build of the current environment.
         */
        private readonly ?Library $library = null,
        /**
         * Directory of the bundled libraries, used outside a phar archive.
         *
         * @var non-empty-string
         */
        private readonly string $localDirectory = self::DEFAULT_BIN_DIR,
        /**
         * Directory relative to the directory of the running phar archive,
         * or {@see null} to use the archive directory itself.
         *
         * @var non-empty-string|null
         */
        private readonly ?string $pharDirectory = self::DEFAULT_PHAR_DIR,
    ) {}

    /**
     * @return non-empty-string
     * @throws UnsupportedOperatingSystemException in case of there is no
     *         bundled library for the current operating system
     * @throws UnsupportedArchitectureException in case of there is no
     *         bundled library for the current CPU architecture
     */
    public function __toString(): string
    {
        return $this->pathname;
    }
}
