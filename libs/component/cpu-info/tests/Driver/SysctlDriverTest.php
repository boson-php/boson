<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\SysctlDriver;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Compares the driver with the "sysctl" command of macOS and BSD.
 */
#[Test]
final class SysctlDriverTest
{
    public function testNothingIsProvidedOnOtherSystems(): void
    {
        self::skipOnSysctlSystems();

        $driver = new SysctlDriver();

        Assert::null($driver->tryGetName(Architecture::Amd64));
        Assert::null($driver->tryGetVendor(Architecture::Amd64));
        Assert::null($driver->tryGetCores(Architecture::Amd64));
        Assert::null($driver->tryGetThreads(Architecture::Amd64));
    }

    public function testThreadsMatchCommand(): void
    {
        $expected = self::requireCommand(['hw.logicalcpu', 'hw.ncpu']);

        Assert::same(new SysctlDriver()->tryGetThreads(Architecture::Amd64), (int) $expected);
    }

    public function testCoresMatchCommand(): void
    {
        $expected = self::requireCommand(['hw.physicalcpu', 'kern.smp.cores']);

        Assert::same(new SysctlDriver()->tryGetCores(Architecture::Amd64), (int) $expected);
    }

    public function testNameMatchesCommand(): void
    {
        $expected = self::requireCommand(['machdep.cpu.brand_string', 'hw.model']);

        Assert::same(new SysctlDriver()->tryGetName(Architecture::Amd64), $expected);
    }

    /**
     * The vendor exists on the Intel Macs only.
     */
    public function testVendorMatchesCommand(): void
    {
        self::requireSysctlSystem();

        Assert::same(new SysctlDriver()->tryGetVendor(Architecture::Amd64), self::command('machdep.cpu.vendor'));
    }

    public function testCoresAreNotMoreThanThreads(): void
    {
        self::requireSysctlSystem();

        $driver = new SysctlDriver();

        $cores = $driver->tryGetCores(Architecture::Amd64);
        $threads = $driver->tryGetThreads(Architecture::Amd64);

        Assert::notNull($cores);
        Assert::notNull($threads);
        Assert::true($cores <= $threads, \sprintf('%d cores, %d threads', $cores, $threads));
    }

    private static function skipOnSysctlSystems(): void
    {
        if (\in_array(\PHP_OS_FAMILY, ['Darwin', 'BSD'], true)) {
            throw new SkipTest('The test requires the system without sysctl');
        }
    }

    private static function requireSysctlSystem(): void
    {
        if (!\in_array(\PHP_OS_FAMILY, ['Darwin', 'BSD'], true)) {
            throw new SkipTest('The sysctl requires macOS or BSD');
        }
    }

    /**
     * Returns the value of the first existing key.
     *
     * @param list<non-empty-string> $keys
     *
     * @return non-empty-string
     */
    private static function requireCommand(array $keys): string
    {
        self::requireSysctlSystem();

        foreach ($keys as $key) {
            $value = self::command($key);

            if ($value !== null) {
                return $value;
            }
        }

        throw new SkipTest(\sprintf('None of the %s keys exist', \implode(', ', $keys)));
    }

    /**
     * @param non-empty-string $key
     *
     * @return non-empty-string|null
     */
    private static function command(string $key): ?string
    {
        $process = \proc_open(['sysctl', '-n', $key], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

        if (!\is_resource($process)) {
            return null;
        }

        $output = \trim((string) \stream_get_contents($pipes[1]));

        if (\proc_close($process) !== 0 || $output === '') {
            return null;
        }

        return $output;
    }
}
