<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;
use Boson\Component\OsInfo\Family\Factory\GlobalsFamilyFactory;

final readonly class OperatingSystem
{
    /**
     * Gets the list of standards supported by this operating system.
     *
     * @var list<StandardInterface>
     */
    public array $standards;

    /**
     * @param iterable<mixed, StandardInterface> $standards
     */
    public function __construct(
        /**
         * Gets the family this operating system belongs to.
         */
        public FamilyInterface $family,
        /**
         * Gets the product name of the operating system without
         * the version and edition details. For example, "Ubuntu",
         * "Windows 11" or "macOS".
         *
         * @var non-empty-string
         */
        public string $name,
        /**
         * Gets the version of the operating system (like "22.04" of
         * Ubuntu or "10.0.22631" of Windows 11).
         *
         * Returns {@see null} if the system has no version (like the
         * rolling release of Arch Linux) or it cannot be detected.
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
        iterable $standards = [],
    ) {
        $this->standards = \iterator_to_array($standards, false);
    }

    /**
     * Detects the current operating system using the default drivers,
     * the unavailable information is replaced with the defaults.
     *
     * The result is detected once and cached for the lifetime of the
     * process, so the "BOSON_OS_*" environment variables must be set
     * before the first call.
     *
     * @api
     */
    public static function createFromGlobals(): self
    {
        static $os = new DefaultOperatingSystemFactory(new GlobalsFamilyFactory())
            ->createOperatingSystem();

        return $os;
    }

    /**
     * Checks if this operating system supports the given standard.
     *
     * This method checks if any of the standards supported by this operating
     * system (including standards of its family) supports the given standard.
     *
     * @api
     */
    public function isSupports(StandardInterface $standard): bool
    {
        foreach ($this->standards as $actual) {
            if ($actual->is($standard)) {
                return true;
            }
        }

        return false;
    }
}
