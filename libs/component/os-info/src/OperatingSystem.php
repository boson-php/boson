<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;

final readonly class OperatingSystem
{
    public function __construct(
        public FamilyInterface $family,
        /**
         * Gets the name of the operating system, like "Ubuntu",
         * "Windows 11" or "macOS".
         *
         * @var non-empty-string
         */
        public string $name,
        /**
         * @var non-empty-string|null
         */
        public ?string $version = null,
        /**
         * @var non-empty-string|null
         */
        public ?string $codename = null,
        /**
         * @var non-empty-string|null
         */
        public ?string $edition = null,
    ) {}

    /**
     * Returns the current operating system.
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
