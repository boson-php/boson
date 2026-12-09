<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Loader;

enum DesktopEnvironment
{
    case GTK;
    case QT;
    case Other;

    /**
     * Lower-cased `XDG_CURRENT_DESKTOP` entries of the Qt-based desktops.
     *
     * @var list<non-empty-string>
     */
    private const array QT_DESKTOPS = ['kde', 'lxqt'];

    public static function createFromGlobals(OperatingSystem $os): self
    {
        if ($os === OperatingSystem::Windows || $os === OperatingSystem::MacOS) {
            return self::Other;
        }

        $currentDesktopEnvironment = $_SERVER['XDG_CURRENT_DESKTOP'] ?? '';

        if (!\is_string($currentDesktopEnvironment)) {
            return self::GTK;
        }

        // The variable contains a colon-separated list
        // of desktop names, like "KDE:Plasma".
        $desktops = \explode(':', \strtolower($currentDesktopEnvironment));

        if (\array_intersect($desktops, self::QT_DESKTOPS) !== []) {
            return self::QT;
        }

        return self::GTK;
    }
}
