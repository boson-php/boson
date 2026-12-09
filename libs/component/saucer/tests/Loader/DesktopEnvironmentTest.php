<?php

declare(strict_types=1);

namespace Boson\Component\Saucer\Tests\Loader;

use Boson\Component\Saucer\Loader\DesktopEnvironment;
use Boson\Component\Saucer\Loader\OperatingSystem;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Lifecycle\AfterTest;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
final class DesktopEnvironmentTest
{
    private mixed $desktop;

    #[BeforeTest]
    public function rememberDesktop(): void
    {
        $this->desktop = $_SERVER['XDG_CURRENT_DESKTOP'] ?? null;
    }

    #[AfterTest]
    public function restoreDesktop(): void
    {
        unset($_SERVER['XDG_CURRENT_DESKTOP']);

        if ($this->desktop !== null) {
            $_SERVER['XDG_CURRENT_DESKTOP'] = $this->desktop;
        }
    }

    #[DataSet([OperatingSystem::Linux, 'KDE', DesktopEnvironment::QT], 'linux kde')]
    #[DataSet([OperatingSystem::Linux, 'kde', DesktopEnvironment::QT], 'linux kde in lower case')]
    #[DataSet([OperatingSystem::Linux, 'KDE:Plasma', DesktopEnvironment::QT], 'linux kde in list')]
    #[DataSet([OperatingSystem::Linux, 'X-Custom:KDE', DesktopEnvironment::QT], 'linux kde at the end of list')]
    #[DataSet([OperatingSystem::Linux, 'LXQt', DesktopEnvironment::QT], 'linux lxqt')]
    #[DataSet([OperatingSystem::Linux, 'GNOME', DesktopEnvironment::GTK], 'linux gnome')]
    #[DataSet([OperatingSystem::Linux, 'ubuntu:GNOME', DesktopEnvironment::GTK], 'linux gnome in list')]
    #[DataSet([OperatingSystem::Linux, '', DesktopEnvironment::GTK], 'linux without desktop')]
    #[DataSet([OperatingSystem::BSD, 'KDE', DesktopEnvironment::QT], 'bsd kde')]
    #[DataSet([OperatingSystem::Windows, 'KDE', DesktopEnvironment::Other], 'windows')]
    #[DataSet([OperatingSystem::MacOS, 'KDE', DesktopEnvironment::Other], 'macos')]
    public function testCreateFromGlobals(OperatingSystem $os, string $desktop, DesktopEnvironment $expected): void
    {
        $_SERVER['XDG_CURRENT_DESKTOP'] = $desktop;

        Assert::same(DesktopEnvironment::createFromGlobals($os), $expected);
    }

    public function testCreateFromGlobalsWithoutVariable(): void
    {
        unset($_SERVER['XDG_CURRENT_DESKTOP']);

        Assert::same(DesktopEnvironment::createFromGlobals(OperatingSystem::Linux), DesktopEnvironment::GTK);
    }

    public function testCreateFromGlobalsWithNotStringVariable(): void
    {
        $_SERVER['XDG_CURRENT_DESKTOP'] = ['KDE'];

        Assert::same(DesktopEnvironment::createFromGlobals(OperatingSystem::Linux), DesktopEnvironment::GTK);
    }
}
