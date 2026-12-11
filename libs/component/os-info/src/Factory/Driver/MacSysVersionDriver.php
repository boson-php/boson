<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the "SystemVersion.plist" file of macOS.
 */
final class MacSysVersionDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    CodenameDriverInterface
{
    /**
     * The codenames by the major version, or by the minor
     * one of the "10.x" versions.
     *
     * Note: The numeric keys (like "11") are converted to integers,
     *       which are found by the numeric strings as well.
     *
     * @var array<array-key, non-empty-string>
     */
    private const array CODENAMES = [
        '10.0' => 'Cheetah',
        '10.1' => 'Puma',
        '10.2' => 'Jaguar',
        '10.3' => 'Panther',
        '10.4' => 'Tiger',
        '10.5' => 'Leopard',
        '10.6' => 'Snow Leopard',
        '10.7' => 'Lion',
        '10.8' => 'Mountain Lion',
        '10.9' => 'Mavericks',
        '10.10' => 'Yosemite',
        '10.11' => 'El Capitan',
        '10.12' => 'Sierra',
        '10.13' => 'High Sierra',
        '10.14' => 'Mojave',
        '10.15' => 'Catalina',
        // Big Sur reports "10.16" to the applications built
        // with the older SDK (the "SYSTEM_VERSION_COMPAT")
        '10.16' => 'Big Sur',
        '11' => 'Big Sur',
        '12' => 'Monterey',
        '13' => 'Ventura',
        '14' => 'Sonoma',
        '15' => 'Sequoia',
        '26' => 'Tahoe',
    ];

    /**
     * @var non-empty-string
     */
    private const string SYS_VERSION_PATHNAME = '/System/Library/CoreServices/SystemVersion.plist';

    /**
     * @var non-empty-string
     */
    private const string SYS_KEY_NAME = 'ProductName';

    /**
     * @var non-empty-string
     */
    private const string SYS_KEY_VERSION = 'ProductVersion';

    private string $systemVersionContents {
        get => $this->systemVersionContents ??= $this->read();
    }

    public function __construct(
        /**
         * @var non-empty-string
         */
        private readonly string $systemVersionPathname = self::SYS_VERSION_PATHNAME,
    ) {}

    public function tryGetName(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Darwin)) {
            return null;
        }

        return $this->tryReadValue(self::SYS_KEY_NAME);
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Darwin)) {
            return null;
        }

        return $this->tryReadValue(self::SYS_KEY_VERSION);
    }

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        $version = $this->tryGetVersion($family);

        if ($version === null) {
            return null;
        }

        // The "10.15" of the "10.15.7", or the "14" of the "14.2.1"
        \preg_match('/^(10\.\d+|\d+)/', $version, $matches);

        return self::CODENAMES[$matches[1] ?? ''] ?? null;
    }

    /**
     * @param non-empty-string $key
     *
     * @return non-empty-string|null
     */
    private function tryReadValue(string $key): ?string
    {
        // The binary plist is not supported
        if (!\str_starts_with($this->systemVersionContents, '<?xml')) {
            return null;
        }

        $pattern = \sprintf('/<key>%s<\/key>\s*<string>(.+?)<\/string>/', \preg_quote($key, '/'));

        \preg_match($pattern, $this->systemVersionContents, $matches);

        if (isset($matches[1]) && $matches[1] !== '') {
            return $matches[1];
        }

        return null;
    }

    private function read(): string
    {
        // The "open_basedir" restriction emits the warning, while
        // the file is optional (like on any OS except macOS)
        if (!@\is_readable($this->systemVersionPathname)) {
            return '';
        }

        return (string) @\file_get_contents($this->systemVersionPathname);
    }
}
