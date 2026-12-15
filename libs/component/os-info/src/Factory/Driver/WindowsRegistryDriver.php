<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\Windows\ProductName;
use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\RegistryInterface;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the Windows version information from the registry.
 */
final readonly class WindowsRegistryDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    CodenameDriverInterface,
    EditionDriverInterface
{
    /**
     * @var non-empty-string
     */
    private const string REG_PATH_OS_INFO = 'SOFTWARE\Microsoft\Windows NT\CurrentVersion';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_NAME = 'ProductName';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_VERSION_MAJOR = 'CurrentMajorVersionNumber';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_VERSION_MINOR = 'CurrentMinorVersionNumber';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_VERSION_BUILD = 'CurrentBuildNumber';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_EDITION = 'EditionID';

    /**
     * The feature update name (like "23H2") since Windows 10 20H2.
     *
     * @var non-empty-string
     */
    private const string REG_KEY_CODENAME = 'DisplayVersion';

    /**
     * The feature update name (like "2004") before Windows 10 20H2.
     *
     * @var non-empty-string
     */
    private const string REG_KEY_CODENAME_LEGACY = 'ReleaseId';

    /**
     * The first build of the Windows 11.
     */
    private const int WIN11_BUILD = 22000;

    public function __construct(
        /**
         * @internal the source of the values is replaceable for the testing purposes only
         */
        private RegistryInterface $registry = new Advapi32Registry(self::REG_PATH_OS_INFO),
    ) {}

    public function tryGetName(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        return $this->readProductName()?->name;
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        $major = $this->registry->readDword(self::REG_KEY_VERSION_MAJOR);

        // The version keys are missing before Windows 10
        if ($major === 0) {
            return null;
        }

        $build = $this->registry->readString(self::REG_KEY_VERSION_BUILD);

        if ($build === '') {
            return null;
        }

        return \sprintf('%d.%d.%s', $major, $this->registry->readDword(self::REG_KEY_VERSION_MINOR), $build);
    }

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        return $this->readNonEmptyString(self::REG_KEY_CODENAME)
            ?? $this->readNonEmptyString(self::REG_KEY_CODENAME_LEGACY);
    }

    public function tryGetEdition(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Windows)) {
            return null;
        }

        // The human-readable edition (like "Pro" of the "Windows 11 Pro")
        // instead of the identifier (like "Professional")
        return $this->readProductName()->edition
            ?? $this->readNonEmptyString(self::REG_KEY_EDITION);
    }

    private function readProductName(): ?ProductName
    {
        $product = $this->registry->readString(self::REG_KEY_NAME);

        // Windows 11 keeps the "Windows 10" product name in the registry:
        // https://learn.microsoft.com/en-us/answers/questions/555857/windows-11-product-name-in-registry
        if (\str_starts_with($product, 'Windows 10')
            && (int) $this->registry->readString(self::REG_KEY_VERSION_BUILD) >= self::WIN11_BUILD) {
            $product = 'Windows 11' . \substr($product, \strlen('Windows 10'));
        }

        return ProductName::tryParse($product);
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string|null
     */
    private function readNonEmptyString(string $name): ?string
    {
        $value = $this->registry->readString($name);

        if ($value === '') {
            return null;
        }

        return $value;
    }
}
