<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the codename of macOS from the license agreement file.
 */
final readonly class MacLicenseAwareDriver implements
    CodenameDriverInterface
{
    /**
     * @var non-empty-string
     */
    private const string SYS_LICENSE_PATHNAME = '/System/Library/CoreServices/Setup Assistant.app/Contents/Resources/en.lproj/OSXSoftwareLicense.rtf';

    public function __construct(
        /**
         * @var non-empty-string
         */
        private string $osxLicensePathname = self::SYS_LICENSE_PATHNAME,
    ) {}

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        if (!$family->is(Family::Darwin)) {
            return null;
        }

        return $this->fetchCodenameFromLicense();
    }

    /**
     * @link https://unix.stackexchange.com/questions/234104/get-osx-codename-from-command-line/458401
     *
     * @return non-empty-string|null
     */
    private function fetchCodenameFromLicense(): ?string
    {
        // The "open_basedir" restriction emits the warning, while
        // the file is optional (like on any OS except macOS)
        $license = (string) @\file_get_contents($this->osxLicensePathname);

        // The codename is followed by the RTF control word,
        // like the "SOFTWARE LICENSE AGREEMENT FOR macOS Sequoia\"
        \preg_match('/SOFTWARE LICENSE AGREEMENT FOR (?:OS X|macOS)\h+([^\\\\\r\n]+)\\\\/i', $license, $matches);

        return $matches[1] ?? null;
    }
}
