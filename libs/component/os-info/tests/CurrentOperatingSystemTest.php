<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Tests;

use Boson\Component\OsInfo\Factory\DefaultOperatingSystemFactory;
use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\OperatingSystem;
use Boson\Component\OsInfo\Standard;
use Testo\Assert;
use Testo\Test;

/**
 * Detects the operating system of the current machine with the default
 * drivers, the output is useful to debug the CI runners.
 */
#[Test]
final class CurrentOperatingSystemTest
{
    public function testCurrentSystemIsDetected(): void
    {
        $os = new DefaultOperatingSystemFactory()->createOperatingSystem();

        \fwrite(\STDERR, \sprintf(
            "\nOS: %s, %s %s, codename: %s, edition: %s, [%s]\n",
            $os->family,
            $os->name,
            $os->version ?? '(no version)',
            $os->codename ?? 'none',
            $os->edition ?? 'none',
            \implode(', ', $os->standards),
        ));

        Assert::same($os->family->name, \PHP_OS_FAMILY);
        Assert::notBlank($os->name);
        // The CI runners (Ubuntu, macOS and Windows) have the versions
        Assert::notBlank($os->version);
    }

    public function testPosixIsSupportedByUnixOnly(): void
    {
        $os = new DefaultOperatingSystemFactory()->createOperatingSystem();

        Assert::same($os->isSupports(Standard::Posix), $os->family->is(Family::Unix));
    }

    public function testGlobalSystemSharesGlobalFamily(): void
    {
        Assert::same(OperatingSystem::createFromGlobals()->family, Family::createFromGlobals());
        Assert::same(OperatingSystem::createFromGlobals(), OperatingSystem::createFromGlobals());
    }
}
