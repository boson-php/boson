<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the "os-release" file of Linux and BSD systems.
 *
 * @link https://www.freedesktop.org/software/systemd/man/latest/os-release.html
 */
final class LinuxOsReleaseDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    CodenameDriverInterface,
    EditionDriverInterface
{
    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_PATHNAME = '/etc/os-release';

    /**
     * The file is read if the default one does not exist.
     *
     * @var non-empty-string
     */
    private const string OS_RELEASE_FALLBACK_PATHNAME = '/usr/lib/os-release';

    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_NAME = 'NAME';

    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_VERSION = 'VERSION_ID';

    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_CODENAME = 'VERSION_CODENAME';

    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_CODENAME_FROM_VERSION = 'VERSION';

    /**
     * @var non-empty-string
     */
    private const string OS_RELEASE_EDITION = 'VARIANT';

    /**
     * @var array<non-empty-string, string>
     */
    private array $info {
        get => $this->info ??= self::parse($this->read());
    }

    public function __construct(
        /**
         * @var non-empty-string
         */
        private readonly string $osReleasePathname = self::OS_RELEASE_PATHNAME,
    ) {}

    public function tryGetName(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Unix)) {
            return null;
        }

        return $this->tryReadValue(self::OS_RELEASE_NAME);
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Unix)) {
            return null;
        }

        $version = $this->tryReadValue(self::OS_RELEASE_VERSION);

        if ($version === null) {
            return null;
        }

        // The numeric part (like "22.04" of the "22.04-lts")
        \preg_match('/^\d+(?:\.\d+){0,3}/', $version, $matches);

        return $matches[0] ?? $version;
    }

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Unix)) {
            return null;
        }

        // The human-readable codename (like "Jammy Jellyfish"
        // of the "22.04.3 LTS (Jammy Jellyfish)")
        \preg_match('/\((.+?)\)$/u', $this->tryReadValue(self::OS_RELEASE_CODENAME_FROM_VERSION) ?? '', $matches);

        $codename = $matches[1] ?? '';

        // Some distributions put the variant into the parentheses
        // instead (like "39 (Workstation Edition)" of Fedora)
        if ($codename !== '' && $codename !== $this->tryReadValue(self::OS_RELEASE_EDITION)) {
            return $codename;
        }

        return $this->tryReadValue(self::OS_RELEASE_CODENAME);
    }

    public function tryGetEdition(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Unix)) {
            return null;
        }

        return $this->tryReadValue(self::OS_RELEASE_EDITION);
    }

    /**
     * @param non-empty-string $key
     *
     * @return non-empty-string|null
     */
    private function tryReadValue(string $key): ?string
    {
        $value = $this->info[$key] ?? '';

        if ($value === '') {
            return null;
        }

        return $value;
    }

    private function read(): string
    {
        $pathnames = [$this->osReleasePathname];

        if ($this->osReleasePathname === self::OS_RELEASE_PATHNAME) {
            $pathnames[] = self::OS_RELEASE_FALLBACK_PATHNAME;
        }

        foreach ($pathnames as $pathname) {
            // The "open_basedir" restriction emits the warning, while
            // the file is optional (like on any OS except Linux and BSD)
            if (@\is_readable($pathname)) {
                return (string) @\file_get_contents($pathname);
            }
        }

        return '';
    }

    /**
     * Parses the "KEY=value" lines, the value may be enclosed in the
     * single or double quotes, the double-quoted one supports the
     * shell escapes of the "$", the quote, the backslash and the backtick.
     *
     * @return array<non-empty-string, string>
     */
    private static function parse(string $contents): array
    {
        $info = [];
        $lines = \preg_split('/\R/', $contents);

        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            // Skips the comments and empty lines
            if (\preg_match('/^\h*([A-Z0-9_]+)=(.*?)\h*$/', $line, $matches) !== 1) {
                continue;
            }

            $info[$matches[1]] = self::unquote($matches[2]);
        }

        return $info;
    }

    private static function unquote(string $value): string
    {
        if (\preg_match('/^"(.*)"$/', $value, $matches) === 1) {
            return (string) \preg_replace('/\\\\([$"\\\\`])/', '$1', $matches[1]);
        }

        if (\preg_match('/^\'(.*)\'$/', $value, $matches) === 1) {
            return $matches[1];
        }

        return $value;
    }
}
