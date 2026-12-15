<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the information provided by PHP, the fallback
 * of the systems without the specific drivers.
 */
final readonly class GenericDriver implements
    NameDriverInterface,
    VersionDriverInterface
{
    public function __construct(
        /**
         * The release of the kernel, like the {@see php_uname()} "r" mode.
         */
        private ?string $release = null,
    ) {}

    /**
     * @return non-empty-string
     */
    public function tryGetName(FamilyInterface $family): string
    {
        /** @var non-empty-string */
        return \php_uname('s');
    }

    /**
     * Returns the release of the kernel as the version of the system.
     *
     * @return non-empty-string|null
     */
    public function tryGetVersion(FamilyInterface $family): ?string
    {
        // The kernels of Linux and Darwin are versioned separately of the systems
        if ($family->is(Family::Linux) || $family->is(Family::Darwin)) {
            return null;
        }

        $release = $this->release ?? \php_uname('r');

        // The numeric part (like "13.2" of the "13.2-RELEASE")
        \preg_match('/^\d+(?:\.\d+){0,3}/', $release, $matches);

        $version = $matches[0] ?? $release;

        if ($version === '') {
            return null;
        }

        return $version;
    }
}
