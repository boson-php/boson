<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\MMXDetector;
use Boson\Component\CpuInfo\Factory\Driver\CpuIdDriver;
use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\Tests\Stub\RecordingExecutor;
use Boson\Component\Pasm\Exception\InternalErrorException;
use Boson\Component\Pasm\Exception\NoAvailableDriverException;
use Boson\Component\Pasm\ExecutorInterface;
use FFI\Env\Exception\EnvironmentException;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Test;

#[Test]
final class CpuIdDriverTest
{
    public function testAllDetectedSetsAreReturned(): void
    {
        self::requireNativeAmd64();

        $sets = new CpuIdDriver(new RecordingExecutor(1))->tryGetInstructionSets(Architecture::Amd64);

        Assert::same($sets, InstructionSet::cases());
    }

    public function testNullIsReturnedWithoutFeatures(): void
    {
        Assert::null(new CpuIdDriver(new RecordingExecutor(0))->tryGetInstructionSets(Architecture::Amd64));
    }

    public function testNothingIsExecutedOnUnsupportedArchitecture(): void
    {
        $executor = new RecordingExecutor(1);

        Assert::null(new CpuIdDriver($executor)->tryGetInstructionSets(Architecture::Arm64));
        Assert::same($executor->code, []);
    }

    /**
     * The declared amd64 (like the "BOSON_CPU_ARCH=amd64") on another
     * machine must not execute the x86-64 code, it kills the process.
     */
    public function testNothingIsExecutedOnForeignMachine(): void
    {
        if (new MMXDetector()->isSupported(Architecture::Amd64)) {
            throw new SkipTest('The test requires the non x86-64 machine');
        }

        $executor = new RecordingExecutor(1);

        Assert::null(new CpuIdDriver($executor)->tryGetInstructionSets(Architecture::Amd64));
        Assert::same($executor->code, []);
    }

    public function testUnavailableExecutorIsIgnored(): void
    {
        self::requireNativeAmd64();

        $failures = [
            NoAvailableDriverException::becauseNoDriverSupported(),
            InternalErrorException::becauseInternalErrorOccurs('mmap failed'),
            new EnvironmentException('FFI is disabled'),
            new \FFI\ParserException('invalid signature'),
            new \FFI\Exception('Failed resolving C function "mmap"'),
        ];

        foreach ($failures as $failure) {
            $executor = new readonly class ($failure) implements ExecutorInterface {
                public function __construct(
                    private \Throwable $failure,
                ) {}

                public function compile(string $signature, string $code): callable
                {
                    throw $this->failure;
                }
            };

            Assert::null(new CpuIdDriver($executor)->tryGetInstructionSets(Architecture::Amd64));
        }
    }

    /**
     * The programming errors must not be hidden.
     */
    public function testUnexpectedErrorIsPropagated(): void
    {
        self::requireNativeAmd64();

        $executor = new class implements ExecutorInterface {
            public function compile(string $signature, string $code): callable
            {
                throw new \LogicException('unexpected');
            }
        };

        try {
            new CpuIdDriver($executor)->tryGetInstructionSets(Architecture::Amd64);
        } catch (\LogicException $e) {
            Assert::same($e->getMessage(), 'unexpected');

            return;
        }

        Assert::fail('The exception is not propagated');
    }

    /**
     * The driver executes the code only on the x86-64 machine.
     */
    private static function requireNativeAmd64(): void
    {
        if (!new MMXDetector()->isSupported(Architecture::Amd64)) {
            throw new SkipTest('The test requires the x86-64 machine');
        }
    }
}
