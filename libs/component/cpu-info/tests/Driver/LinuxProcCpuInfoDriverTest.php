<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfoDriver;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Composer\Autoload\ClassLoader;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Lifecycle\AfterTest;
use Testo\Test;

#[Test]
final class LinuxProcCpuInfoDriverTest
{
    private const string FIXTURES = __DIR__ . '/../Fixture/cpuinfo';

    /**
     * @var list<non-empty-string>
     */
    private array $temporary = [];

    #[AfterTest]
    public function removeTemporaryFiles(): void
    {
        foreach ($this->temporary as $pathname) {
            @\unlink($pathname);
        }

        $this->temporary = [];
    }

    public function testHyperThreadingProcessorIsRead(): void
    {
        $driver = self::driver('x86-2-cores-4-threads.txt');

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'GenuineIntel');
        Assert::same($driver->tryGetName(Architecture::Amd64), 'Intel(R) Core(TM) i7-10700 CPU @ 2.90GHz');
        Assert::same($driver->tryGetCores(Architecture::Amd64), 2);
        Assert::same($driver->tryGetThreads(Architecture::Amd64), 4);
    }

    public function testKernelFlagsAreMapped(): void
    {
        $sets = self::driver('x86-2-cores-4-threads.txt')->tryGetInstructionSets(Architecture::Amd64);

        Assert::notNull($sets);
        Assert::same(self::names($sets), [
            'mmx', 'sse', 'sse2', 'em64t', 'sse3', 'ssse3', 'fma3', 'sse4.1',
            'sse4.2', 'popcnt', 'aes', 'avx', 'f16c', 'avx2',
        ]);
    }

    /**
     * The cores and the threads of all sockets are counted.
     */
    public function testMultiSocketSystemCountsAllSockets(): void
    {
        $driver = self::driver('x86-2-sockets.txt');

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'AuthenticAMD');
        Assert::same($driver->tryGetCores(Architecture::Amd64), 4);
        Assert::same($driver->tryGetThreads(Architecture::Amd64), 4);
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Amd64) ?? []), ['mmx', 'sse', 'sse2']);
    }

    /**
     * ARM does not provide the topology, the vendor and the name, and
     * has the system-wide segment at the end of the file, so the vendor
     * and the name are resolved by the implementer and the part.
     */
    public function testArmProcessorWithoutTopologyIsRead(): void
    {
        $driver = self::driver('arm-raspberry-pi.txt');

        Assert::same($driver->tryGetVendor(Architecture::Arm64), 'ARM');
        Assert::same($driver->tryGetName(Architecture::Arm64), 'Cortex-A72');
        Assert::same($driver->tryGetCores(Architecture::Arm64), 4);
        Assert::same($driver->tryGetThreads(Architecture::Arm64), 4);
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Arm64) ?? []), ['neon', 'crc32']);
    }

    /**
     * The server processor of the GitHub ARM runners (Azure Cobalt 100).
     */
    public function testArmServerProcessorIsRead(): void
    {
        $driver = self::driver('arm64-neoverse-n2.txt');

        Assert::same($driver->tryGetVendor(Architecture::Arm64), 'ARM');
        Assert::same($driver->tryGetName(Architecture::Arm64), 'Neoverse-N2');
        Assert::same($driver->tryGetThreads(Architecture::Arm64), 2);
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Arm64) ?? []), [
            'neon', 'aes', 'crc32', 'sve', 'sve2',
        ]);
    }

    /**
     * The name of the known part wins the generic name of the 32-bit
     * ARM, the unknown one falls back to it, and the unknown
     * implementer provides no vendor.
     */
    #[DataSet(['0x41', '0xd03', 'ARM', 'Cortex-A53'], 'known part')]
    #[DataSet(['0x41', '0xfff', 'ARM', 'ARMv7 Processor rev 4 (v7l)'], 'unknown part')]
    #[DataSet(['0xC0', '0xAC3', 'Ampere', 'Ampere-1'], 'upper case')]
    #[DataSet(['0x99', '0xd03', null, 'ARMv7 Processor rev 4 (v7l)'], 'unknown implementer')]
    public function testArmProcessorIsResolvedByPart(string $implementer, string $part, ?string $vendor, string $name): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(\implode("\n", [
            "processor\t: 0",
            "model name\t: ARMv7 Processor rev 4 (v7l)",
            "Features\t: half thumb fastmult vfp edsp neon vfpv3 tls vfpv4 idiva idivt",
            "CPU implementer\t: {$implementer}",
            "CPU part\t: {$part}",
        ])));

        Assert::same($driver->tryGetVendor(Architecture::Arm), $vendor);
        Assert::same($driver->tryGetName(Architecture::Arm), $name);
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Arm) ?? []), ['neon']);
    }

    /**
     * The x86 "flags" win the ARM "Features".
     */
    public function testFlagsWinFeatures(): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(
            "processor\t: 0\nvendor_id\t: GenuineIntel\nflags\t: sse\nFeatures\t: asimd\nCPU implementer\t: 0x41\n",
        ));

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'GenuineIntel');
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Amd64) ?? []), ['sse']);
    }

    public function testEmptyFileProvidesNothing(): void
    {
        self::assertNothingIsProvided(self::driver('empty.txt'));
    }

    public function testMissingFileProvidesNothing(): void
    {
        self::assertNothingIsProvided(new LinuxProcCpuInfoDriver(self::FIXTURES . '/missing.txt'));
    }

    public function testFileIsReadOnce(): void
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'cpuinfo');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        try {
            \copy(self::FIXTURES . '/x86-2-cores-4-threads.txt', $pathname);

            $driver = new LinuxProcCpuInfoDriver($pathname);

            Assert::same($driver->tryGetCores(Architecture::Amd64), 2);

            \unlink($pathname);

            Assert::same($driver->tryGetThreads(Architecture::Amd64), 4);
        } finally {
            if (\is_file($pathname)) {
                \unlink($pathname);
            }
        }
    }

    /**
     * The "open_basedir" restriction must not emit the warning, the
     * strict error handlers (like Laravel and Symfony ones) turn it
     * into the exception.
     */
    public function testFileOutsideOpenBasedirProvidesNothing(): void
    {
        $vendor = \dirname((string) new \ReflectionClass(ClassLoader::class)->getFileName(), 2);
        $root = (string) \realpath(\dirname($vendor));

        // The temporary file must be outside the "open_basedir"
        if (\str_starts_with((string) \realpath(\sys_get_temp_dir()), $root)) {
            throw new SkipTest('The temporary directory is inside the project');
        }

        $pathname = \tempnam(\sys_get_temp_dir(), 'cpuinfo');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        try {
            \copy(self::FIXTURES . '/x86-2-cores-4-threads.txt', $pathname);

            $process = \proc_open([
                \PHP_BINARY,
                '-d', 'open_basedir=' . $root,
                __DIR__ . '/../Fixture/open-basedir.php',
                $vendor . '/autoload.php',
                $pathname,
            ], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

            Assert::true(\is_resource($process));

            $output = \stream_get_contents($pipes[1]);
            $errors = \stream_get_contents($pipes[2]);

            Assert::same(\proc_close($process), 0, (string) $errors);
            Assert::same($output, '[null,null,null,null,null]');
        } finally {
            \unlink($pathname);
        }
    }

    /**
     * The name, the vendor and the flags of the first processor are used.
     */
    public function testFirstProcessorWins(): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(
            "processor\t: 0\nvendor_id\t: First\nmodel name\t: First CPU\nflags\t\t: mmx\n\n"
            . "processor\t: 1\nvendor_id\t: Second\nmodel name\t: Second CPU\nflags\t\t: sse\n",
        ));

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'First');
        Assert::same($driver->tryGetName(Architecture::Amd64), 'First CPU');
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Amd64) ?? []), ['mmx']);
    }

    /**
     * The empty value of the first processor is taken from the next one.
     */
    public function testEmptyValueIsTakenFromNextProcessor(): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(
            "processor\t: 0\nvendor_id\t:\nmodel name\t:\nflags\t\t:\n\n"
            . "processor\t: 1\nvendor_id\t: Second\nmodel name\t: Second CPU\nflags\t\t: sse\n",
        ));

        Assert::same($driver->tryGetVendor(Architecture::Amd64), 'Second');
        Assert::same($driver->tryGetName(Architecture::Amd64), 'Second CPU');
        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Amd64) ?? []), ['sse']);
    }

    /**
     * Each value is available without reading the others first.
     */
    #[DataSet(['tryGetVendor', 'GenuineIntel'])]
    #[DataSet(['tryGetName', 'Intel(R) Core(TM) i7-10700 CPU @ 2.90GHz'])]
    #[DataSet(['tryGetCores', 2])]
    #[DataSet(['tryGetThreads', 4])]
    public function testEachValueIsReadOnItsOwn(string $method, string|int $expected): void
    {
        Assert::same(self::driver('x86-2-cores-4-threads.txt')->{$method}(Architecture::Amd64), $expected);
    }

    public function testInstructionSetsAreReadOnTheirOwn(): void
    {
        Assert::notNull(self::driver('x86-2-cores-4-threads.txt')->tryGetInstructionSets(Architecture::Amd64));
    }

    /**
     * Each kernel flag of the supported instruction sets is mapped.
     */
    public function testAllKnownFlagsAreMapped(): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(
            "processor\t: 0\nflags\t\t: mmx sse sse2 pni sse3 ssse3 sse4_1 sse4_2 fma avx avx2 avx512f aes lm popcnt f16c"
            . " neon asimd sve sve2 crc32 unknown MMX\n",
        ));

        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Amd64) ?? []), [
            'mmx', 'sse', 'sse2', 'sse3', 'sse3', 'ssse3', 'sse4.1', 'sse4.2', 'fma3',
            'avx', 'avx2', 'avx512f', 'aes', 'em64t', 'popcnt', 'f16c',
            'neon', 'neon', 'sve', 'sve2', 'crc32',
        ]);
    }

    /**
     * The value may follow the colon without the space, and the
     * system-wide segment (like the "Hardware" of ARM) may go first.
     */
    public function testLooseFormatIsRead(): void
    {
        $driver = new LinuxProcCpuInfoDriver($this->temporary(
            "Hardware:BCM2835\n\nprocessor:0\nmodel name:ARMv7\n\nprocessor:1\nmodel name:ARMv7",
        ));

        Assert::same($driver->tryGetName(Architecture::Arm), 'ARMv7');
        Assert::same($driver->tryGetThreads(Architecture::Arm), 2);
    }

    private static function assertNothingIsProvided(LinuxProcCpuInfoDriver $driver): void
    {
        Assert::null($driver->tryGetVendor(Architecture::Amd64));
        Assert::null($driver->tryGetName(Architecture::Amd64));
        Assert::null($driver->tryGetCores(Architecture::Amd64));
        Assert::null($driver->tryGetThreads(Architecture::Amd64));
        Assert::null($driver->tryGetInstructionSets(Architecture::Amd64));
    }

    /**
     * @return non-empty-string
     */
    private function temporary(string $contents): string
    {
        $pathname = \tempnam(\sys_get_temp_dir(), 'cpuinfo');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        \file_put_contents($pathname, $contents);

        return $this->temporary[] = $pathname;
    }

    /**
     * @param non-empty-string $fixture
     */
    private static function driver(string $fixture): LinuxProcCpuInfoDriver
    {
        return new LinuxProcCpuInfoDriver(self::FIXTURES . '/' . $fixture);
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
}
