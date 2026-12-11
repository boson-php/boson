<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\SysctlDriver;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\CpuInfo\Tests\Stub\InMemorySysctl;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

/**
 * Compares the driver with the "sysctl" command of macOS and BSD.
 */
#[Test]
final class SysctlDriverTest
{
    /**
     * The first non-empty key wins, the C string terminator
     * and the padding are trimmed.
     */
    #[DataSet([['machdep.cpu.brand_string' => "Apple M1\0", 'hw.model' => 'MacBookPro'], 'Apple M1'], 'brand string')]
    #[DataSet([['machdep.cpu.brand_string' => " \0", 'hw.model' => "  Intel CPU \0"], 'Intel CPU'], 'empty brand string')]
    #[DataSet([['hw.model' => 'Intel CPU'], 'Intel CPU'], 'model')]
    #[DataSet([[], null], 'nothing')]
    public function testNameIsRead(array $values, ?string $expected): void
    {
        $driver = new SysctlDriver(new InMemorySysctl($values));

        Assert::same($driver->tryGetName(Architecture::Amd64), $expected);
    }

    public function testVendorIsRead(): void
    {
        $driver = new SysctlDriver(new InMemorySysctl(['machdep.cpu.vendor' => "GenuineIntel\0"]));

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'GenuineIntel');
        Assert::null(new SysctlDriver(new InMemorySysctl())->tryGetVendor(Architecture::Amd64));
    }

    /**
     * The counts are the native "int" or "int64_t", the first
     * positive count wins.
     */
    #[DataSet([['hw.physicalcpu' => "\x08\x00\x00\x00"], 8], 'int')]
    #[DataSet([['hw.physicalcpu' => "\x10\x00\x00\x00\x00\x00\x00\x00"], 16], 'int64')]
    #[DataSet([['hw.physicalcpu' => "\x01\x00\x00\x00"], 1], 'one')]
    #[DataSet([['hw.physicalcpu' => "\x00\x00\x00\x00", 'kern.smp.cores' => "\x04\x00\x00\x00"], 4], 'zero')]
    #[DataSet([['hw.physicalcpu' => "\xFF\xFF\xFF\xFF", 'kern.smp.cores' => "\x04\x00\x00\x00"], 4], 'negative')]
    #[DataSet([['hw.physicalcpu' => "\x08\x00", 'kern.smp.cores' => "\x04\x00\x00\x00"], 4], 'unknown size')]
    #[DataSet([['hw.physicalcpu' => "\x08\x00\x00\x00", 'kern.smp.cores' => "\x04\x00\x00\x00"], 8], 'first key')]
    #[DataSet([['hw.physicalcpu' => "\x00\x00\x00\x00"], null], 'nothing positive')]
    #[DataSet([[], null], 'nothing')]
    public function testCoresAreRead(array $values, ?int $expected): void
    {
        $driver = new SysctlDriver(new InMemorySysctl($values));

        Assert::same($driver->tryGetCores(Architecture::Amd64), $expected);
    }

    public function testThreadsAreRead(): void
    {
        $driver = new SysctlDriver(new InMemorySysctl([
            'hw.logicalcpu' => "\x00\x00\x00\x00",
            'hw.ncpu' => "\x0C\x00\x00\x00",
        ]));

        Assert::same($driver->tryGetThreads(Architecture::Amd64), 12);
    }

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
     * The vendor key exists on the Intel Macs only.
     */
    public function testVendorMatchesCommand(): void
    {
        self::requireSysctlSystem();

        $expected = self::command('machdep.cpu.vendor');

        if ($expected === null && self::command('hw.optional.arm64') === '1') {
            $expected = 'Apple';
        }

        Assert::same(new SysctlDriver()->tryGetVendor(Architecture::Amd64), $expected);
    }

    /**
     * Each Apple Silicon supports NEON, AES and CRC32.
     */
    public function testAppleSiliconInstructionSetsAreRead(): void
    {
        if (\PHP_OS_FAMILY !== 'Darwin' || self::command('hw.optional.arm64') !== '1') {
            throw new SkipTest('The test requires the Apple Silicon');
        }

        $sets = new SysctlDriver()->tryGetInstructionSets(Architecture::Arm64);

        Assert::notNull($sets);
        Assert::same(self::names($sets), ['neon', 'aes', 'crc32']);
    }

    /**
     * The Apple Silicon has no vendor key.
     */
    #[DataSet([['hw.optional.arm64' => "\x01\x00\x00\x00"], 'Apple'], 'apple silicon')]
    #[DataSet([['hw.optional.arm64' => "\x00\x00\x00\x00"], null], 'not apple silicon')]
    #[DataSet([['hw.optional.arm64' => "\x01\x00\x00\x00", 'machdep.cpu.vendor' => 'GenuineIntel'], 'GenuineIntel'], 'vendor key wins')]
    public function testAppleSiliconVendorIsRead(array $values, ?string $expected): void
    {
        $driver = new SysctlDriver(new InMemorySysctl($values));

        Assert::same($driver->tryGetVendor(Architecture::Arm64), $expected);
    }

    /**
     * The first existing key of each feature is used.
     */
    #[DataSet([[
        'hw.optional.AdvSIMD' => "\x01\x00\x00\x00",
        'hw.optional.arm.FEAT_AES' => "\x01\x00\x00\x00",
        'hw.optional.armv8_crc32' => "\x01\x00\x00\x00",
    ], ['neon', 'aes', 'crc32']], 'all')]
    #[DataSet([[
        'hw.optional.neon' => "\x01\x00\x00\x00",
        'hw.optional.arm.FEAT_CRC32' => "\x01\x00\x00\x00",
    ], ['neon', 'crc32']], 'fallback keys')]
    #[DataSet([[
        'hw.optional.AdvSIMD' => "\x00\x00\x00\x00",
        'hw.optional.neon' => "\x01\x00\x00\x00",
        'hw.optional.arm.FEAT_AES' => "\x00\x00\x00\x00",
    ], []], 'first existing key wins')]
    #[DataSet([[], null], 'no keys')]
    public function testArmInstructionSetsAreRead(array $values, ?array $expected): void
    {
        $sets = new SysctlDriver(new InMemorySysctl($values))->tryGetInstructionSets(Architecture::Arm64);

        if ($sets !== null) {
            $sets = self::names($sets);
        }

        Assert::same($sets, $expected);
    }

    /**
     * The x86 process of the Rosetta 2 is detected by the CPUID.
     */
    public function testInstructionSetsOfOtherArchitecturesAreIgnored(): void
    {
        $driver = new SysctlDriver(new InMemorySysctl(['hw.optional.AdvSIMD' => "\x01\x00\x00\x00"]));

        Assert::null($driver->tryGetInstructionSets(Architecture::Amd64));
        Assert::notNull($driver->tryGetInstructionSets(Architecture::Arm));
    }

    /**
     * @param iterable<mixed, InstructionSetInterface> $sets
     *
     * @return list<non-empty-string>
     */
    private static function names(iterable $sets): array
    {
        $names = [];

        foreach ($sets as $set) {
            $names[] = $set->name;
        }

        return $names;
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
