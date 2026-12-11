<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\DefaultCentralProcessorFactory;
use Boson\Component\CpuInfo\InstructionSet;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

/**
 * Detects the CPU of the current machine with the default drivers,
 * the output is useful to debug the CI runners.
 */
#[Test]
final class CentralProcessorTest
{
    public function testCurrentProcessorIsDetected(): void
    {
        $cpu = new DefaultCentralProcessorFactory()->createCentralProcessor();

        \fwrite(\STDERR, \sprintf(
            "\nCPU: %s, %s, %s, %d cores, %d threads, [%s]\n",
            $cpu->arch,
            $cpu->vendor,
            $cpu->name ?? 'no name',
            $cpu->cores,
            $cpu->threads,
            \implode(', ', $cpu->instructionSets),
        ));

        Assert::notBlank($cpu->vendor);
        Assert::true($cpu->cores >= 1);
        Assert::true($cpu->threads >= $cpu->cores);
    }

    public function testX86ProcessorSupportsBaselineInstructionSets(): void
    {
        $cpu = new DefaultCentralProcessorFactory()->createCentralProcessor();

        if (!$cpu->arch->is(Architecture::Amd64)) {
            throw new SkipTest(\sprintf('The test requires the amd64, "%s" given', $cpu->arch));
        }

        Assert::true($cpu->isSupports(InstructionSet::SSE2));
        Assert::true($cpu->isSupports(InstructionSet::EM64T));
    }

    public function testGlobalProcessorIsCached(): void
    {
        Assert::same(CentralProcessor::createFromGlobals(), CentralProcessor::createFromGlobals());
    }

    public function testGlobalProcessorSharesGlobalArchitecture(): void
    {
        Assert::same(CentralProcessor::createFromGlobals()->arch, Architecture::createFromGlobals());
        Assert::same(Architecture::createFromGlobals(), Architecture::createFromGlobals());
    }
}
