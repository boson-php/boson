<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\Windows\ProductName;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the Windows information provided by PHP, the fallback
 * of the {@see WindowsRegistryDriver}.
 */
final readonly class WindowsGenericDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    EditionDriverInterface
{
    public function __construct(
        /**
         * The version of the system, like the {@see php_uname()}
         * "v" mode ("build 22631 (Windows 11 Pro)").
         */
        private ?string $systemVersion = null,
    ) {}

    /**
     * @return non-empty-string|null
     */
    public function tryGetName(FamilyInterface $family): ?string
    {
        return $this->tryGetProductName($family)?->name;
    }

    /**
     * @return non-empty-string|null
     */
    public function tryGetEdition(FamilyInterface $family): ?string
    {
        return $this->tryGetProductName($family)?->edition;
    }

    /**
     * @return non-empty-string|null
     */
    public function tryGetVersion(FamilyInterface $family): ?string
    {
        // PHP defines all "PHP_WINDOWS_VERSION_*" constants on Windows
        if (!$family->is(Family::Windows) || !\defined('PHP_WINDOWS_VERSION_BUILD')) {
            return null;
        }

        return \vsprintf('%d.%d.%d', [
            \PHP_WINDOWS_VERSION_MAJOR,
            \PHP_WINDOWS_VERSION_MINOR,
            \PHP_WINDOWS_VERSION_BUILD,
        ]);
    }

    private function tryGetProductName(FamilyInterface $family): ?ProductName
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        // The product name of the "build 22631 (Windows 11 Pro)"
        \preg_match('/\(([^()]+)\)$/', $this->systemVersion ?? \php_uname('v'), $matches);

        return ProductName::tryParse($matches[1] ?? '');
    }
}
