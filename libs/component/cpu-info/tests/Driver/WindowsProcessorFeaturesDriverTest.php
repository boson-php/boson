<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\Driver\WindowsProcessorFeaturesDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo\Kernel32ProcessorFeatures;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo\ProcessorFeaturesInterface;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class WindowsProcessorFeaturesDriverTest
{
    /**
     * @param list<int> $present
     * @param list<non-empty-string> $expected
     */
    #[DataSet([[19, 30, 31, 46, 47], ['neon', 'aes', 'crc32', 'sve', 'sve2']], 'all')]
    #[DataSet([[19, 31], ['neon', 'crc32']], 'snapdragon without crypto')]
    #[DataSet([[], []], 'none')]
    public function testArmFeaturesAreRead(array $present, array $expected): void
    {
        $driver = new WindowsProcessorFeaturesDriver(self::features($present));

        Assert::same(self::names($driver->tryGetInstructionSets(Architecture::Arm64) ?? []), $expected);
    }

    /**
     * The x86 instruction sets are detected by the CPUID.
     */
    public function testOtherArchitecturesAreIgnored(): void
    {
        $driver = new WindowsProcessorFeaturesDriver(self::features([19]));

        Assert::null($driver->tryGetInstructionSets(Architecture::Amd64));
        Assert::notNull($driver->tryGetInstructionSets(Architecture::Arm));
    }

    public function testUnavailableFeaturesProvideNothing(): void
    {
        $driver = new WindowsProcessorFeaturesDriver(new class implements ProcessorFeaturesInterface {
            public function isPresent(int $feature): ?bool
            {
                return null;
            }
        });

        Assert::null($driver->tryGetInstructionSets(Architecture::Arm64));
    }

    /**
     * The library is missing on any OS except Windows.
     */
    public function testMissingLibraryChecksNothing(): void
    {
        if (\PHP_OS_FAMILY === 'Windows') {
            throw new SkipTest('The kernel32 library exists on Windows');
        }

        Assert::null(new Kernel32ProcessorFeatures()->isPresent(19));
    }

    /**
     * The x86 features of the "winnt.h" are compared with the CPUID,
     * so the binding is checked on the x86 runners too.
     */
    public function testRealFeaturesMatchCpuId(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows' || !Architecture::createFromGlobals()->is(Architecture::Amd64)) {
            throw new SkipTest('The test requires Windows on x86-64');
        }

        $features = new Kernel32ProcessorFeatures();
        $cpu = CentralProcessor::createFromGlobals();

        // PF_AVX2_INSTRUCTIONS_AVAILABLE and PF_AVX512F_INSTRUCTIONS_AVAILABLE
        Assert::same($features->isPresent(40), $cpu->isSupports(InstructionSet::AVX2));
        Assert::same($features->isPresent(41), $cpu->isSupports(InstructionSet::AVX512F));
    }

    public function testRealArmFeaturesAreRead(): void
    {
        if (\PHP_OS_FAMILY !== 'Windows' || !Architecture::createFromGlobals()->is(Architecture::Arm)) {
            throw new SkipTest('The test requires Windows on ARM');
        }

        $sets = new WindowsProcessorFeaturesDriver()->tryGetInstructionSets(Architecture::Arm64);

        Assert::notNull($sets);
        Assert::true(\in_array('neon', self::names($sets), true));
    }

    /**
     * @param list<int> $present
     */
    private static function features(array $present): ProcessorFeaturesInterface
    {
        return new readonly class ($present) implements ProcessorFeaturesInterface {
            /**
             * @param list<int> $present
             */
            public function __construct(
                private array $present,
            ) {}

            public function isPresent(int $feature): bool
            {
                return \in_array($feature, $this->present, true);
            }
        };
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
