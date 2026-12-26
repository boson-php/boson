<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Tests;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\Architecture\Factory\DefaultArchitectureFactory;
use Boson\Component\CpuInfo\Architecture\Factory\EnvArchitectureFactory;
use Boson\Component\CpuInfo\Architecture\Factory\GenericArchitectureFactory;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Exception\InvalidArchitectureException;
use Testo\Assert;
use Testo\Data\DataSet;
use Testo\Expect;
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
    #[DataSet(['armv5tel', Architecture::Arm], 'armv5 little endian')]
    #[DataSet(['armv7b', Architecture::Arm], 'armv7 big endian')]
    #[DataSet(['armv8b', Architecture::Arm], 'armv8 big endian')]
    #[DataSet(['aarch64_be', Architecture::Arm64], 'arm64 big endian')]
    #[DataSet(['riscv32', Architecture::RiscV32], 'risc-v 32-bit')]
    #[DataSet(['riscv64', Architecture::RiscV64], 'risc-v 64-bit')]
    #[DataSet(['ppc64le', Architecture::PowerPc64], 'powerpc little endian')]
    public function testNameIsResolved(string $name, ArchitectureInterface $expected): void
    {
        Assert::same(Architecture::of($name), $expected);
        Assert::true(Architecture::isBuiltin($name));
    }

    #[DataSet(['amd64', Architecture::Amd64], 'case name')]
    #[DataSet(['AMD64', Architecture::Amd64], 'upper case')]
    #[DataSet(['x86_64', Architecture::Amd64], 'alias')]
    #[DataSet(['aarch64', Architecture::Arm64], 'arm64 alias')]
    public function testCaseIsResolved(string $name, ArchitectureInterface $expected): void
    {
        Assert::same(Architecture::from($name), $expected);
        Assert::same(Architecture::tryFrom($name), $expected);
    }

    /**
     * The machine name is an open set of values, so it is resolved
     * by the {@see Architecture::of()} only.
     */
    public function testMachineNameIsNotCase(): void
    {
        Assert::null(Architecture::tryFrom('armv5tel'));
        Assert::same(Architecture::of('armv5tel'), Architecture::Arm);
    }

    public function testUnknownNameIsRejected(): void
    {
        Assert::null(Architecture::tryFrom('s390x'));
        Assert::null(Architecture::tryFrom('armv'));
        Assert::null(Architecture::tryFrom('armada'));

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

    public function testHierarchyAcceptsNamedArgument(): void
    {
        Assert::true(Architecture::Amd64->is(arch: Architecture::x86));
    }

    public function testArchitectureWithPredefinedNameIsCreated(): void
    {
        $custom = new Architecture('AMD64');

        Assert::same($custom->name, 'amd64');
        Assert::null($custom->parent);
        Assert::notSame($custom, Architecture::Amd64);
        Assert::true($custom->equals(Architecture::Amd64));
    }

    public function testEmptyNameIsRejected(): never
    {
        Expect::exception(InvalidArchitectureException::class);

        Architecture::of('');
    }

    public function testCustomArchitecture(): void
    {
        $custom = new Architecture('S390X');

        Assert::same($custom->name, 's390x');
        Assert::same((string) $custom, 's390x');
        Assert::same($custom->toString(), 's390x');
        Assert::null($custom->parent);
        Assert::false($custom->equals('s390x'));
        Assert::false($custom->is(Architecture::x86));
        Assert::false(Architecture::isBuiltin('s390x'));
    }

    public function testUnusedCustomArchitectureIsNotKept(): void
    {
        $reference = \WeakReference::create(Architecture::of('unused'));

        // Freed right after the last reference is removed,
        // without waiting for the cycle collector
        Assert::null($reference->get());
    }

    public function testCustomArchitectureIsCreatedOnce(): void
    {
        $custom = Architecture::of('s390x');

        Assert::same($custom->name, 's390x');
        Assert::same(Architecture::of('S390X'), $custom);
        Assert::same(Architecture::of($custom), $custom);
        Assert::same(Architecture::of(Architecture::Amd64), Architecture::Amd64);
        Assert::notSame(new Architecture('s390x'), $custom);
    }

    public function testCustomArchitectureIsCreatedByFunction(): void
    {
        $custom = Architecture::of('X32', static fn(Architecture $base): Architecture => new Architecture(
            name: $base->name,
            parent: Architecture::Amd64,
        ));

        Assert::same($custom->name, 'x32');
        Assert::same($custom->parent, Architecture::Amd64);
        Assert::same(Architecture::of('x32'), $custom);
    }

    public function testKnownArchitectureIsNotCreatedByFunction(): void
    {
        $otherwise = static function (): never {
            Assert::fail('The function must not be called');
        };

        $given = new Architecture('s390x');
        $created = Architecture::of('loongarch64');

        Assert::same(Architecture::of($given, $otherwise), $given);
        Assert::same(Architecture::of('x86_64', $otherwise), Architecture::Amd64);
        Assert::same(Architecture::of('armv5tel', $otherwise), Architecture::Arm);
        Assert::same(Architecture::of('loongarch64', $otherwise), $created);
    }

    public function testUnknownArchitectureNameIsCaseInsensitive(): void
    {
        Assert::true(new Architecture('S390X')->equals(new Architecture('s390x')));
        Assert::false(new Architecture('s390x')->equals(new Architecture('s390')));
    }

    /**
     * The current machine must be resolved on any CI runner.
     */
    public function testCurrentMachineIsResolved(): void
    {
        $arch = new GenericArchitectureFactory()->createArchitecture();

        Assert::notBlank($arch->name);
    }

    public function testBuiltinMachineIsResolved(): void
    {
        Assert::same(new GenericArchitectureFactory(machine: 'x86_64')->createArchitecture(), Architecture::Amd64);
    }

    /**
     * An architecture unknown to the library is a valid architecture
     * of the machine, the empty machine name is the default one.
     */
    #[DataSet(['S390X', 's390x'], 'unknown')]
    #[DataSet(['', 'unknown'], 'empty')]
    public function testUnknownMachineIsCustomArchitecture(string $machine, string $expected): void
    {
        $arch = new GenericArchitectureFactory(machine: $machine)->createArchitecture();

        Assert::same($arch->name, $expected);
        Assert::null($arch->parent);
        Assert::false($arch->is(Architecture::x86));
    }

    public function testCustomArchitectureInheritsParent(): void
    {
        $custom = new Architecture('custom', Architecture::Amd64);

        Assert::true($custom->is(Architecture::Amd64));
        Assert::true($custom->is(Architecture::x86));
        Assert::false($custom->is(Architecture::Arm));
        Assert::false(Architecture::Amd64->is($custom));
    }

    /**
     * The "PROCESSOR_ARCHITECTURE" of Windows duplicates the machine
     * of the process, so the variable of any other OS is not trusted.
     */
    public function testDefaultFactoryIgnoresWindowsVariable(): void
    {
        $machine = new GenericArchitectureFactory()->createArchitecture();

        self::withServer(['PROCESSOR_ARCHITECTURE' => 'riscv64'], static function () use ($machine): void {
            Assert::true(new DefaultArchitectureFactory()->createArchitecture()->equals($machine));
        });
    }

    public function testDefaultFactoryIsOverriddenByEnvironment(): void
    {
        self::withServer([EnvArchitectureFactory::DEFAULT_OVERRIDE_ENV_NAME => 'riscv64'], static function (): void {
            Assert::same(new DefaultArchitectureFactory()->createArchitecture(), Architecture::RiscV64);
        });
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

    /**
     * The "putenv()" at runtime does not change the "$_SERVER".
     */
    public function testEnvironmentOfProcessIsRead(): void
    {
        $factory = new EnvArchitectureFactory(
            delegate: self::fixed(Architecture::x86),
            envVariableNames: ['BOSON_TEST_PUTENV_ARCH'],
        );

        \putenv('BOSON_TEST_PUTENV_ARCH=riscv64');

        try {
            Assert::same($factory->createArchitecture(), Architecture::RiscV64);
        } finally {
            \putenv('BOSON_TEST_PUTENV_ARCH');
        }
    }

    public function testDefaultOverrideVariable(): void
    {
        $factory = EnvArchitectureFactory::createForOverrideEnvVariables(self::fixed(Architecture::x86));

        self::withServer([EnvArchitectureFactory::DEFAULT_OVERRIDE_ENV_NAME => 'x86_64'], static function () use ($factory): void {
            Assert::same($factory->createArchitecture(), Architecture::Amd64);
        });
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
