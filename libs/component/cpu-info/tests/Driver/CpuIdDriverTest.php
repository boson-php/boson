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

        Assert::same($sets, [
            InstructionSet::MMX,
            InstructionSet::SSE,
            InstructionSet::SSE2,
            InstructionSet::SSE3,
            InstructionSet::SSSE3,
            InstructionSet::SSE4_1,
            InstructionSet::SSE4_2,
            InstructionSet::FMA3,
            InstructionSet::AVX,
            InstructionSet::AVX2,
            InstructionSet::AVX512F,
            InstructionSet::AES,
            InstructionSet::EM64T,
            InstructionSet::POPCNT,
            InstructionSet::F16C,
        ]);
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
     * The vendor is the EBX, EDX and ECX registers of the CPUID leaf 0.
     */
    public function testVendorIsReadFromRegisters(): void
    {
        self::requireNativeAmd64();

        $executor = new class implements ExecutorInterface {
            public function compile(string $signature, string $code): callable
            {
                $register = \substr($code, -4, 2);

                // "Genu" "ineI" "ntel" of the EBX, EDX and ECX
                return static fn(): int => match ($register) {
                    "\x89\xD8" => 0x756E6547,
                    "\x89\xD0" => 0x49656E69,
                    "\x89\xC8" => 0x6C65746E,
                    default => 0,
                };
            }
        };

        Assert::same(new CpuIdDriver($executor)->tryGetVendor(Architecture::Amd64), 'GenuineIntel');
    }

    /**
     * The registers without the printable characters are not the vendor.
     */
    public function testInvalidVendorIsIgnored(): void
    {
        self::requireNativeAmd64();

        Assert::null(new CpuIdDriver(new RecordingExecutor(0))->tryGetVendor(Architecture::Amd64));
        Assert::null(new CpuIdDriver(new RecordingExecutor(1))->tryGetVendor(Architecture::Amd64));
        Assert::null(new CpuIdDriver(new RecordingExecutor(0x20202020))->tryGetVendor(Architecture::Amd64));
    }

    public function testVendorIsNotReadOnUnsupportedArchitecture(): void
    {
        $executor = new RecordingExecutor(0x756E6547);

        Assert::null(new CpuIdDriver($executor)->tryGetVendor(Architecture::Arm64));
        Assert::same($executor->code, []);
    }

    public function testUnavailableExecutorProvidesNoVendor(): void
    {
        self::requireNativeAmd64();

        $executor = new class implements ExecutorInterface {
            public function compile(string $signature, string $code): callable
            {
                throw NoAvailableDriverException::becauseNoDriverSupported();
            }
        };

        Assert::null(new CpuIdDriver($executor)->tryGetVendor(Architecture::Amd64));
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
