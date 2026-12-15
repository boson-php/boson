<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;

/**
 * Information about an operating system.
 */
final readonly class OperatingSystem
{
    public function __construct(
        /**
         * Gets the family this operating system belongs to.
         */
        public FamilyInterface $family,
        /**
         * Gets the name of the operating system, like "Ubuntu",
         * "Windows 11" or "macOS".
         *
         * @var non-empty-string
         */
        public string $name,
        /**
         * Gets the version of the operating system, or {@see null}
         * in case of the version is not available.
         *
         * @var non-empty-string|null
         */
        public ?string $version = null,
        /**
         * Gets the codename of the operating system.
         *
         * @var non-empty-string|null
         */
        public ?string $codename = null,
        /**
         * Gets the edition of the operating system.
         *
         * @var non-empty-string|null
         */
        public ?string $edition = null,
    ) {}

    /**
     * Returns the current operating system.
     *
     * Note: The result is cached for the lifetime of the process.
     *
     * @api
     */
    public static function createFromGlobals(): self
    {
        static $os = new DefaultOperatingSystemFactory()
            ->createOperatingSystem();

        return $os;
    }
}
