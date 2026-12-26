<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Architecture\Factory\GenericArchitectureFactory;
use Boson\Component\CpuInfo\Factory\Driver\CpuIdDriver;
use Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfoDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\Pasm\Executor;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Executes the real CPUID instruction on the x86-64 CPU.
 */
#[Test]
final class NativeCpuIdTest
{
    /**
     * Each x86-64 CPU supports these instruction sets.
     */
    public function testBaselineInstructionSetsAreDetected(): void
    {
        $this->skipUnlessAmd64();

        $sets = $this->detect();

        foreach ([InstructionSet::MMX, InstructionSet::SSE, InstructionSet::SSE2, InstructionSet::EM64T] as $set) {
            Assert::true(\in_array($set, $sets, true), \sprintf('%s is not detected', $set));
        }
    }

    /**
     * The CPUID results must match the flags of the Linux kernel.
     */
    public function testResultMatchesLinuxKernel(): void
    {
        $this->skipUnlessAmd64();

        if (!\is_readable(LinuxProcCpuInfoDriver::DEFAULT_CPU_INFO_FILE)) {
            throw new SkipTest('The /proc/cpuinfo is not available');
        }

        $kernel = \iterator_to_array(
            new LinuxProcCpuInfoDriver()->tryGetInstructionSets(Architecture::Amd64) ?? [],
            false,
        );

        $names = static fn(array $sets): array => \array_values(\array_unique(\array_map(
            static fn(InstructionSetInterface $set): string => $set->name,
            $sets,
        )));

        $expected = $names($kernel);
        $actual = $names($this->detect());

        \sort($expected);
        \sort($actual);

        Assert::same($actual, $expected);
    }

    /**
     * The vendor of the CPUID matches the vendor of the system.
     */
    public function testVendorMatchesSystem(): void
    {
        $this->skipUnlessAmd64();

        $vendor = new CpuIdDriver(new Executor())->tryGetVendor(Architecture::Amd64);

        Assert::notNull($vendor);
        Assert::string($vendor)->matchesRegex('/^[\x20-\x7E]{12}$/');

        $expected = new LinuxProcCpuInfoDriver()->tryGetVendor(Architecture::Amd64)
            ?? new WindowsRegistryDriver()->tryGetVendor(Architecture::Amd64);

        if ($expected !== null) {
            Assert::same($vendor, $expected);
        }
    }

    public function testRepeatedDetectionIsStable(): void
    {
        $this->skipUnlessAmd64();

        $executor = new Executor();
        $driver = new CpuIdDriver($executor);

        $first = $driver->tryGetInstructionSets(Architecture::Amd64);

        for ($i = 0; $i < 100; ++$i) {
            Assert::same($driver->tryGetInstructionSets(Architecture::Amd64), $first);
        }
    }

    private function skipUnlessAmd64(): void
    {
        $arch = new GenericArchitectureFactory()->createArchitecture();

        if (!$arch->is(Architecture::Amd64)) {
            throw new SkipTest(\sprintf('CPUID requires the x86-64 CPU, "%s" given', $arch));
        }
    }

    /**
     * @return list<InstructionSetInterface>
     */
    private function detect(): array
    {
        $sets = new CpuIdDriver(new Executor())->tryGetInstructionSets(Architecture::Amd64);

        Assert::notNull($sets);

        return \iterator_to_array($sets, false);
    }
}
