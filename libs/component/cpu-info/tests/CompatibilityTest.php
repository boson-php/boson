<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\CentralProcessorFactoryInterface;
use Boson\Component\CpuInfo\Factory\Driver\CpuId\DetectorInterface;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\Pasm\ExecutorInterface;
use Testo\Assert;
use Testo\Test;

/**
 * Note: Changing the behavior of these tests is allowed ONLY when updating
 *       a MAJOR version of the package.
 */
#[Test]
final class CompatibilityTest
{
    public function testArchitectureInterfaceCompatibility(): void
    {
        $architecture = new class implements ArchitectureInterface {
            public string $name {
                get {}
            }
            public ?ArchitectureInterface $parent {
                get {}
            }

            public function is(ArchitectureInterface $arch): bool {}

            public function equals(mixed $other): bool {}

            public function toString(): string {}

            public function __toString(): string {}
        };

        Assert::instanceOf($architecture, ArchitectureInterface::class);
    }

    public function testInstructionSetInterfaceCompatibility(): void
    {
        $instructionSet = new class implements InstructionSetInterface {
            public string $name {
                get {}
            }

            public function equals(mixed $other): bool {}

            public function toString(): string {}

            public function __toString(): string {}
        };

        Assert::instanceOf($instructionSet, InstructionSetInterface::class);
    }

    public function testDetectorInterfaceCompatibility(): void
    {
        $detector = new class implements DetectorInterface {
            public function isSupported(ArchitectureInterface $arch): bool {}

            public function detect(ExecutorInterface $executor): ?InstructionSetInterface {}
        };

        Assert::instanceOf($detector, DetectorInterface::class);
    }

    public function testArchitectureFactoryInterfaceCompatibility(): void
    {
        $factory = new class implements ArchitectureFactoryInterface {
            public function createArchitecture(): ArchitectureInterface {}
        };

        Assert::instanceOf($factory, ArchitectureFactoryInterface::class);
    }

    public function testCentralProcessorFactoryInterfaceCompatibility(): void
    {
        $factory = new class implements CentralProcessorFactoryInterface {
            public function createCentralProcessor(): CentralProcessor {}
        };

        Assert::instanceOf($factory, CentralProcessorFactoryInterface::class);
    }
}
