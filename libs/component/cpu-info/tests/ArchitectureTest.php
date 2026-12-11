<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\Architecture\Factory\EnvArchitectureFactory;
use Boson\Component\CpuInfo\Architecture\Factory\GenericArchitectureFactory;
use Boson\Component\CpuInfo\Architecture\Factory\InMemoryArchitectureFactory;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Test;

#[Test]
final class ArchitectureTest
{
    /**
     * The names returned by the `uname -m`, the `PROCESSOR_ARCHITECTURE`
     * and the Debian architecture names.
     */
    #[DataSet(['x86_64', Architecture::Amd64], 'linux amd64')]
    #[DataSet(['AMD64', Architecture::Amd64], 'windows amd64')]
    #[DataSet(['aarch64', Architecture::Arm64], 'linux arm64')]
    #[DataSet(['arm64', Architecture::Arm64], 'macos arm64')]
    #[DataSet(['ARM64', Architecture::Arm64], 'windows arm64')]
    #[DataSet(['i686', Architecture::x86], 'linux x86')]
    #[DataSet(['x86', Architecture::x86], 'windows x86')]
    #[DataSet(['armv7l', Architecture::Arm], 'raspberry pi 32-bit')]
    #[DataSet(['riscv32', Architecture::RiscV32], 'risc-v 32-bit')]
    #[DataSet(['riscv64', Architecture::RiscV64], 'risc-v 64-bit')]
    #[DataSet(['ppc64le', Architecture::PowerPc64], 'powerpc little endian')]
    public function testNameIsResolved(string $name, ArchitectureInterface $expected): void
    {
        Assert::same(Architecture::from($name), $expected);
        Assert::same(Architecture::tryFrom($name), $expected);
    }

    public function testUnknownNameIsRejected(): void
    {
        Assert::null(Architecture::tryFrom('s390x'));

        try {
            Architecture::from('s390x');
        } catch (\ValueError $e) {
            Assert::string($e->getMessage())->contains('s390x');

            return;
        }

        Assert::fail('ValueError is not thrown');
    }

    public function testCasesAreUnique(): void
    {
        $names = \array_map(static fn(ArchitectureInterface $arch): string => $arch->name, Architecture::cases());

        Assert::same($names, \array_values(\array_unique($names)));
        Assert::count($names, 13);
    }

    public function testHierarchy(): void
    {
        Assert::true(Architecture::Amd64->is(Architecture::x86));
        Assert::true(Architecture::Amd64->is(Architecture::Amd64));
        Assert::false(Architecture::x86->is(Architecture::Amd64));
        Assert::true(Architecture::Arm64->is(Architecture::Arm));
        Assert::false(Architecture::Arm64->is(Architecture::x86));
        Assert::true(Architecture::RiscV64->is(Architecture::RiscV32));
        Assert::true(Architecture::Arm64->parent === Architecture::Arm);
        Assert::null(Architecture::Arm->parent);
    }

    public function testCustomArchitectureEqualsBuiltinWithSameName(): void
    {
        $custom = new Architecture('amd64');

        Assert::true($custom->equals(Architecture::Amd64));
        Assert::true(Architecture::Amd64->equals($custom));
        Assert::true($custom->is(Architecture::Amd64));
        Assert::true($custom->is(Architecture::x86));
        Assert::false($custom->is(Architecture::Arm));
        Assert::false($custom->equals(Architecture::x86));
        Assert::false($custom->equals('amd64'));
        Assert::same((string) $custom, 'amd64');
        Assert::same($custom->toString(), 'amd64');
    }

    /**
     * The current machine must be resolved on any CI runner.
     */
    public function testCurrentMachineIsResolved(): void
    {
        $arch = new GenericArchitectureFactory()->createArchitecture();

        Assert::notBlank($arch->name);
    }

    public function testEnvironmentOverridesArchitecture(): void
    {
        $factory = new EnvArchitectureFactory(
            delegate: self::fixed(Architecture::x86),
            envVariableNames: ['BOSON_TEST_ARCH_1', 'BOSON_TEST_ARCH_2'],
        );

        self::withServer(['BOSON_TEST_ARCH_2' => 'aarch64'], static function () use ($factory): void {
            Assert::same($factory->createArchitecture(), Architecture::Arm64);
        });

        // The empty variable is ignored
        self::withServer(['BOSON_TEST_ARCH_1' => '', 'BOSON_TEST_ARCH_2' => 'riscv64'], static function () use ($factory): void {
            Assert::same($factory->createArchitecture(), Architecture::RiscV64);
        });

        self::withServer([], static function () use ($factory): void {
            Assert::same($factory->createArchitecture(), Architecture::x86);
        });
    }

    /**
     * An architecture unknown to the library is a valid
     * architecture, like the one of the "uname -m".
     */
    public function testEnvironmentAcceptsUnknownArchitecture(): void
    {
        $factory = new EnvArchitectureFactory(
            delegate: self::fixed(Architecture::x86),
            envVariableNames: ['BOSON_TEST_ARCH'],
        );

        self::withServer(['BOSON_TEST_ARCH' => 'S390X'], static function () use ($factory): void {
            $arch = $factory->createArchitecture();

            Assert::same($arch->name, 's390x');
            Assert::null($arch->parent);
        });
    }

    public function testDefaultOverrideVariable(): void
    {
        $factory = EnvArchitectureFactory::createForOverrideEnvVariables(self::fixed(Architecture::x86));

        self::withServer([EnvArchitectureFactory::DEFAULT_OVERRIDE_ENV_NAME => 'x86_64'], static function () use ($factory): void {
            Assert::same($factory->createArchitecture(), Architecture::Amd64);
        });
    }

    public function testInMemoryFactoryCreatesArchitectureOnce(): void
    {
        $delegate = new class implements ArchitectureFactoryInterface {
            public int $calls = 0;

            public function createArchitecture(): ArchitectureInterface
            {
                ++$this->calls;

                return Architecture::Amd64;
            }
        };

        $factory = new InMemoryArchitectureFactory($delegate);

        Assert::same($factory->createArchitecture(), Architecture::Amd64);
        Assert::same($factory->createArchitecture(), Architecture::Amd64);
        Assert::same($delegate->calls, 1);
    }

    private static function fixed(ArchitectureInterface $arch): ArchitectureFactoryInterface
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
     * @param array<non-empty-string, string> $variables
     */
    private static function withServer(array $variables, \Closure $action): void
    {
        $backup = $_SERVER;

        foreach ($variables as $name => $value) {
            $_SERVER[$name] = $value;
        }

        try {
            $action();
        } finally {
            $_SERVER = $backup;
        }
    }
}
