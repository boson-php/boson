<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\StandardInterface;

/**
 * Reads the information provided by PHP, the fallback
 * of the systems without the specific drivers.
 */
final readonly class GenericDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    StandardsDriverInterface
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
     * Returns the release of the kernel (like "13.2" of the FreeBSD
     * "13.2-RELEASE"), which is the version of the system, except for
     * Linux and Darwin, which kernels are versioned separately.
     *
     * @return non-empty-string|null
     */
    public function tryGetVersion(FamilyInterface $family): ?string
    {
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

    /**
     * @return list<StandardInterface>
     */
    public function tryGetStandards(FamilyInterface $family): array
    {
        if ($family->is(Family::Unix)) {
            return [Standard::Posix];
        }

        return [];
    }
}
