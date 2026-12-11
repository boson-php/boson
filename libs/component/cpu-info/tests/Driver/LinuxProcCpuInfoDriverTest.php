<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfoDriver;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Composer\Autoload\ClassLoader;
use Testo\Assert;
use Testo\Test;

#[Test]
final class LinuxProcCpuInfoDriverTest
{
    private const string FIXTURES = __DIR__ . '/../Fixture/cpuinfo';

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
     * ARM does not provide the topology, the vendor, the name and the
     * flags, and has the system-wide segment at the end of the file.
     */
    public function testArmProcessorWithoutTopologyIsRead(): void
    {
        $driver = self::driver('arm-raspberry-pi.txt');

        Assert::null($driver->tryGetVendor(Architecture::Arm64));
        Assert::null($driver->tryGetName(Architecture::Arm64));
        Assert::same($driver->tryGetCores(Architecture::Arm64), 4);
        Assert::same($driver->tryGetThreads(Architecture::Arm64), 4);
        Assert::null($driver->tryGetInstructionSets(Architecture::Arm64));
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
        $pathname = \tempnam(\sys_get_temp_dir(), 'cpuinfo');

        if ($pathname === false || $pathname === '') {
            Assert::fail('Could not create the temporary file');
        }

        try {
            \copy(self::FIXTURES . '/x86-2-cores-4-threads.txt', $pathname);

            $process = \proc_open([
                \PHP_BINARY,
                '-d', 'open_basedir=' . \dirname($vendor),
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

    private static function assertNothingIsProvided(LinuxProcCpuInfoDriver $driver): void
    {
        Assert::null($driver->tryGetVendor(Architecture::Amd64));
        Assert::null($driver->tryGetName(Architecture::Amd64));
        Assert::null($driver->tryGetCores(Architecture::Amd64));
        Assert::null($driver->tryGetThreads(Architecture::Amd64));
        Assert::null($driver->tryGetInstructionSets(Architecture::Amd64));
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
