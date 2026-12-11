<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\CentralProcessorFactory;
use Boson\Component\CpuInfo\Factory\CentralProcessorFactoryInterface;
use Boson\Component\CpuInfo\Factory\Driver\EnvDriver;
use Boson\Component\CpuInfo\Factory\Driver\InstructionSetsDriverInterface;
use Boson\Component\CpuInfo\Factory\Driver\VendorDriverInterface;
use Boson\Component\CpuInfo\Factory\InMemoryCentralProcessorFactory;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Testo\Assert;
use Testo\Test;

#[Test]
final class CentralProcessorFactoryTest
{
    public function testDefaultsAreUsedWithoutDrivers(): void
    {
        $cpu = self::factory([])->createCentralProcessor();

        Assert::same($cpu->arch, Architecture::Amd64);
        Assert::same($cpu->vendor, CentralProcessorFactory::DEFAULT_UNKNOWN_VENDOR);
        Assert::null($cpu->name);
        Assert::same($cpu->cores, 1);
        Assert::same($cpu->threads, 1);
        Assert::same($cpu->instructionSets, []);
    }

    public function testFirstNonNullResultWins(): void
    {
        $cpu = self::factory([
            new EnvDriver(),
            self::vendor(null),
            self::vendor('first'),
            self::vendor('second'),
        ])->createCentralProcessor();

        Assert::same($cpu->vendor, 'first');
    }

    public function testDriversOfOtherKindsAndForeignObjectsAreSkipped(): void
    {
        $cpu = self::factory([
            new \stdClass(),
            self::instructionSets([InstructionSet::AVX]),
            self::vendor('vendor'),
        ])->createCentralProcessor();

        Assert::same($cpu->vendor, 'vendor');
        Assert::same($cpu->instructionSets, [InstructionSet::AVX]);
    }

    /**
     * The empty list of the instruction sets is a result,
     * the next drivers are not asked.
     */
    public function testEmptyInstructionSetsAreResult(): void
    {
        $cpu = self::factory([
            self::instructionSets([]),
            self::instructionSets([InstructionSet::AVX]),
        ])->createCentralProcessor();

        Assert::same($cpu->instructionSets, []);
    }

    /**
     * The "BOSON_CPU_THREADS=2" on the 8-core CPU means 2 threads.
     */
    public function testCoresAreLimitedByThreads(): void
    {
        $cpu = self::withCounts(cores: '8', threads: '2');

        Assert::same($cpu->cores, 2);
        Assert::same($cpu->threads, 2);
    }

    /**
     * The override of the cores ("BOSON_CPU_CORES=16") wins
     * the detected threads (8 threads).
     */
    public function testOverriddenCoresWinDetectedThreads(): void
    {
        $cpu = self::withConflict(override: 'cores', overridden: '16', detected: '8');

        Assert::same($cpu->cores, 16);
        Assert::same($cpu->threads, 16);
    }

    /**
     * The override of the threads ("BOSON_CPU_THREADS=2") wins
     * the detected cores (8 cores).
     */
    public function testOverriddenThreadsWinDetectedCores(): void
    {
        $cpu = self::withConflict(override: 'threads', overridden: '2', detected: '8');

        Assert::same($cpu->cores, 2);
        Assert::same($cpu->threads, 2);
    }

    public function testUnknownThreadsAreEqualToCores(): void
    {
        $cpu = self::withCounts(cores: '8', threads: '');

        Assert::same($cpu->cores, 8);
        Assert::same($cpu->threads, 8);
    }

    public function testUnknownCoresAreOne(): void
    {
        $cpu = self::withCounts(cores: '', threads: '16');

        Assert::same($cpu->cores, 1);
        Assert::same($cpu->threads, 16);
    }

    /**
     * The first driver overrides one count, the second one
     * detects the other count.
     *
     * @param 'cores'|'threads' $override
     */
    private static function withConflict(string $override, string $overridden, string $detected): CentralProcessor
    {
        $overrideDriver = new EnvDriver(coresEnvVariableNames: ['BOSON_TEST_OVERRIDE']);
        $detectedDriver = new EnvDriver(threadsEnvVariableNames: ['BOSON_TEST_DETECTED']);

        if ($override === 'threads') {
            $overrideDriver = new EnvDriver(threadsEnvVariableNames: ['BOSON_TEST_OVERRIDE']);
            $detectedDriver = new EnvDriver(coresEnvVariableNames: ['BOSON_TEST_DETECTED']);
        }

        $_SERVER['BOSON_TEST_OVERRIDE'] = $overridden;
        $_SERVER['BOSON_TEST_DETECTED'] = $detected;

        try {
            return self::factory([$overrideDriver, $detectedDriver])->createCentralProcessor();
        } finally {
            unset($_SERVER['BOSON_TEST_OVERRIDE'], $_SERVER['BOSON_TEST_DETECTED']);
        }
    }

    private static function withCounts(string $cores, string $threads): CentralProcessor
    {
        $driver = new EnvDriver(
            coresEnvVariableNames: ['BOSON_TEST_CORES'],
            threadsEnvVariableNames: ['BOSON_TEST_THREADS'],
        );

        $_SERVER['BOSON_TEST_CORES'] = $cores;
        $_SERVER['BOSON_TEST_THREADS'] = $threads;

        try {
            return self::factory([$driver])->createCentralProcessor();
        } finally {
            unset($_SERVER['BOSON_TEST_CORES'], $_SERVER['BOSON_TEST_THREADS']);
        }
    }

    public function testCustomUnknownVendor(): void
    {
        $factory = new CentralProcessorFactory(
            architectureFactory: self::arch(Architecture::Amd64),
            unknownVendor: 'nobody',
        );

        Assert::same($factory->createCentralProcessor()->vendor, 'nobody');
    }

    public function testDriversAreAskedWithCurrentArchitecture(): void
    {
        $driver = new class implements VendorDriverInterface {
            public ?ArchitectureInterface $arch = null;

            public function tryGetVendor(ArchitectureInterface $arch): ?string
            {
                $this->arch = $arch;

                return null;
            }
        };

        new CentralProcessorFactory(self::arch(Architecture::Arm64), [$driver])->createCentralProcessor();

        Assert::same($driver->arch, Architecture::Arm64);
    }

    public function testInMemoryFactoryCreatesProcessorOnce(): void
    {
        $delegate = new class implements CentralProcessorFactoryInterface {
            public int $calls = 0;

            public function createCentralProcessor(): CentralProcessor
            {
                ++$this->calls;

                return new CentralProcessor(Architecture::Amd64, 'vendor');
            }
        };

        $factory = new InMemoryCentralProcessorFactory($delegate);

        Assert::same($factory->createCentralProcessor(), $factory->createCentralProcessor());
        Assert::same($delegate->calls, 1);
    }

    public function testProcessorSupportsEqualInstructionSet(): void
    {
        $cpu = new CentralProcessor(
            arch: Architecture::Amd64,
            vendor: 'vendor',
            instructionSets: [InstructionSet::AVX],
        );

        Assert::true($cpu->isSupports(InstructionSet::AVX));
        Assert::true($cpu->isSupports(new InstructionSet('avx')));
        Assert::false($cpu->isSupports(InstructionSet::AVX2));
    }

    /**
     * @param iterable<mixed, object> $drivers
     */
    private static function factory(iterable $drivers): CentralProcessorFactory
    {
        return new CentralProcessorFactory(self::arch(Architecture::Amd64), $drivers);
    }

    private static function arch(ArchitectureInterface $arch): ArchitectureFactoryInterface
    {
        return new readonly class ($arch) implements ArchitectureFactoryInterface {
            public function __construct(
                private ArchitectureInterface $arch,
            ) {}

            public function createArchitecture(): ArchitectureInterface
            {
                return $this->arch;
            }
        };
    }

    /**
     * @param non-empty-string|null $vendor
     */
    private static function vendor(?string $vendor): VendorDriverInterface
    {
        return new readonly class ($vendor) implements VendorDriverInterface {
            public function __construct(
                private ?string $vendor,
            ) {}

            public function tryGetVendor(ArchitectureInterface $arch): ?string
            {
                return $this->vendor;
            }
        };
    }

    /**
     * @param list<InstructionSetInterface> $sets
     */
    private static function instructionSets(array $sets): InstructionSetsDriverInterface
    {
        return new readonly class ($sets) implements InstructionSetsDriverInterface {
            /**
             * @param list<InstructionSetInterface> $sets
             */
            public function __construct(
                private array $sets,
            ) {}

            public function tryGetInstructionSets(ArchitectureInterface $arch): iterable
            {
                return $this->sets;
            }
        };
    }
}
