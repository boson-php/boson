<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Factory\Driver\Windows\ProductName;
use Boson\Component\OsInfo\Factory\Driver\WindowsRegistry\Advapi32;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;
use FFI\CData;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;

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
     * Restricts the type of the value to the REG_SZ.
     */
    private const int RRF_RT_REG_SZ = 0x00000002;

    /**
     * Restricts the type of the value to the REG_DWORD.
     */
    private const int RRF_RT_REG_DWORD = 0x00000010;

    /**
     * The registry root of the HKLM, the sign-extended value of the
     *
     * ```
     *  ((HKEY)(LONG_PTR)(LONG)0x80000002)
     * ```
     */
    private const int HKEY_LOCAL_MACHINE = 0xFFFFFFFF << 32 | 0x80000002;

    /**
     * The maximum size of the string value, including the terminating zero.
     */
    private const int BUFFER_SIZE = 255;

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

    private Advapi32 $advapi32;

    public function __construct()
    {
        $this->advapi32 = new \ReflectionClass(Advapi32::class)
            ->newLazyProxy(static fn(): Advapi32 => new Advapi32());
    }

    public function tryGetName(FamilyInterface $family): ?string
    {
        if (!self::isAvailable($family)) {
            return null;
        }

        try {
            return $this->readProductName()?->name;
        } catch (FFIException) {
            // The library is loaded lazily, on the first call
            return null;
        }
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        if (!self::isAvailable($family)) {
            return null;
        }

        try {
            return $this->readVersion();
        } catch (FFIException) {
            return null;
        }
    }

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        if (!self::isAvailable($family)) {
            return null;
        }

        try {
            return self::nonEmpty($this->readString(self::REG_KEY_CODENAME))
                ?? self::nonEmpty($this->readString(self::REG_KEY_CODENAME_LEGACY));
        } catch (FFIException) {
            return null;
        }
    }

    public function tryGetEdition(FamilyInterface $family): ?string
    {
        if (!self::isAvailable($family)) {
            return null;
        }

        try {
            // The human-readable edition (like "Pro" of the "Windows 11 Pro")
            // instead of the identifier (like "Professional")
            return $this->readProductName()->edition
                ?? self::nonEmpty($this->readString(self::REG_KEY_EDITION));
        } catch (FFIException) {
            return null;
        }
    }

    private static function isAvailable(FamilyInterface $family): bool
    {
        return $family->is(Family::Windows) && Runtime::isAvailable();
    }

    /**
     * @throws FFIException in case of the library cannot be loaded
     */
    private function readProductName(): ?ProductName
    {
        $product = $this->readString(self::REG_KEY_NAME);

        // Windows 11 keeps the "Windows 10" product name in the registry:
        // https://learn.microsoft.com/en-us/answers/questions/555857/windows-11-product-name-in-registry
        if (\str_starts_with($product, 'Windows 10')
            && (int) $this->readString(self::REG_KEY_VERSION_BUILD) >= self::WIN11_BUILD) {
            $product = 'Windows 11' . \substr($product, \strlen('Windows 10'));
        }

        return ProductName::tryParse($product);
    }

    /**
     * @return non-empty-string|null
     * @throws FFIException in case of the library cannot be loaded
     */
    private function readVersion(): ?string
    {
        $major = $this->readDword(self::REG_KEY_VERSION_MAJOR);

        // The version keys are missing before Windows 10
        if ($major === 0) {
            return null;
        }

        $build = $this->readString(self::REG_KEY_VERSION_BUILD);

        if ($build === '') {
            return null;
        }

        return \sprintf('%d.%d.%s', $major, $this->readDword(self::REG_KEY_VERSION_MINOR), $build);
    }

    /**
     * Returns an empty string if the value cannot be read.
     *
     * @param non-empty-string $name
     *
     * @throws FFIException in case of the library cannot be loaded
     */
    private function readString(string $name): string
    {
        $buffer = $this->advapi32->new(\sprintf('char[%d]', self::BUFFER_SIZE));

        $size = $this->read($name, self::RRF_RT_REG_SZ, $buffer);

        // The size includes the terminating zero
        return \rtrim(\FFI::string($buffer, $size), "\0");
    }

    /**
     * Returns zero if the value cannot be read.
     *
     * @param non-empty-string $name
     *
     * @throws FFIException in case of the library cannot be loaded
     */
    private function readDword(string $name): int
    {
        $buffer = $this->advapi32->new('DWORD');

        if ($this->read($name, self::RRF_RT_REG_DWORD, $buffer) === 0) {
            return 0;
        }

        return self::toInt($buffer->cdata);
    }

    /**
     * Returns the size of the value, or zero if it cannot be read.
     *
     * @param non-empty-string $name
     * @param int<0, 4294967295> $type
     *
     * @return int<0, max>
     * @throws FFIException in case of the library cannot be loaded
     */
    private function read(string $name, int $type, CData $buffer): int
    {
        $size = $this->advapi32->new('DWORD');
        $size->cdata = \FFI::sizeof($buffer);

        $status = $this->advapi32->RegGetValueA(
            hKey: $this->advapi32->cast('HKEY', self::HKEY_LOCAL_MACHINE),
            lpSubKey: self::REG_PATH_OS_INFO,
            lpValue: $name,
            dwFlags: $type,
            pdwType: null,
            pvData: \FFI::addr($buffer),
            pcbData: \FFI::addr($size),
        );

        if ($status !== 0) {
            return 0;
        }

        return \max(0, self::toInt($size->cdata));
    }

    /**
     * The value is written by the system function, so it is unknown
     * to the static analysis.
     */
    private static function toInt(mixed $value): int
    {
        if (!\is_int($value)) {
            return 0;
        }

        return $value;
    }

    /**
     * @return non-empty-string|null
     */
    private static function nonEmpty(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        return $value;
    }
}
