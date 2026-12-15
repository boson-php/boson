<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Component\CpuInfo\Architecture\ArchitectureImpl;
use Boson\Component\CpuInfo\Architecture\Factory\DefaultArchitectureFactory;
use Boson\Component\CpuInfo\Exception\InvalidArchitectureException;

require_once __DIR__ . '/Architecture/constants.php';

/**
 * Implements enum-like structure representing predefined CPU architectures.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class Architecture implements ArchitectureInterface
{
    use ArchitectureImpl;

    /**
     * Creates the custom architecture, the predefined one
     * is provided by the {@see Architecture::of()}.
     *
     * ```
     * new Architecture('s390x'); // OK
     * new Architecture('amd64'); // InvalidArchitectureException
     * ```
     *
     * @throws InvalidArchitectureException in case of the name is empty
     *         or the name of a predefined architecture is passed
     */
    public function __construct(string $name, ?ArchitectureInterface $parent = null)
    {
        if ($name === '') {
            throw InvalidArchitectureException::becauseNameIsEmpty();
        }

        if (self::tryFromMachine($name) !== null) {
            throw InvalidArchitectureException::becauseNameIsBuiltIn($name);
        }

        $this->name = \strtolower($name);
        $this->parent = $parent;
    }

    /**
     * Intel x86 architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface x86 = Architecture\X86;

    /**
     * AMD64 architecture (64-bit x86)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Amd64 = Architecture\AMD64;

    /**
     * ARM architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Arm = Architecture\ARM;

    /**
     * ARM64 architecture (64-bit ARM)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Arm64 = Architecture\ARM64;

    /**
     * Intel Itanium architecture
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Itanium = Architecture\ITANIUM;

    /**
     * RISC-V architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface RiscV32 = Architecture\RISCV32;

    /**
     * RISC-V architecture (64-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface RiscV64 = Architecture\RISCV64;

    /**
     * MIPS architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Mips = Architecture\MIPS;

    /**
     * MIPS architecture (64-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Mips64 = Architecture\MIPS64;

    /**
     * PowerPC architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface PowerPc = Architecture\PPC;

    /**
     * PowerPC architecture (64-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface PowerPc64 = Architecture\PPC64;

    /**
     * SPARC architecture (32-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Sparc = Architecture\SPARC;

    /**
     * SPARC architecture (64-bit)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const ArchitectureInterface Sparc64 = Architecture\SPARC64;

    /**
     * @var non-empty-array<non-empty-lowercase-string, ArchitectureInterface>
     */
    private const array CASES = [
        'x86' => Architecture::x86,
        'i386' => Architecture::x86,
        'i486' => Architecture::x86,
        'i586' => Architecture::x86,
        'i686' => Architecture::x86,
        'ia32' => Architecture::x86,
        'amd64' => Architecture::Amd64,
        'x64' => Architecture::Amd64,
        'x86_64' => Architecture::Amd64,
        'arm64' => Architecture::Arm64,
        'aarch64' => Architecture::Arm64,
        'arm64ilp32' => Architecture::Arm64,
        'aarch64_be' => Architecture::Arm64,
        'arm' => Architecture::Arm,
        'armel' => Architecture::Arm,
        'armhf' => Architecture::Arm,
        'armv6l' => Architecture::Arm,
        'armv7l' => Architecture::Arm,
        'armv8l' => Architecture::Arm,
        'mips' => Architecture::Mips,
        'mipsel' => Architecture::Mips,
        'mips64' => Architecture::Mips64,
        'mips64el' => Architecture::Mips64,
        'ppc' => Architecture::PowerPc,
        'powerpc' => Architecture::PowerPc,
        'powerpcspe' => Architecture::PowerPc,
        'ppc64' => Architecture::PowerPc64,
        'ppc64el' => Architecture::PowerPc64,
        'ppc64le' => Architecture::PowerPc64,
        'riscv32' => Architecture::RiscV32,
        'riscv64' => Architecture::RiscV64,
        'sparc' => Architecture::Sparc,
        'sparc64' => Architecture::Sparc64,
        'ia64' => Architecture::Itanium,
    ];

    /**
     * Returns the architecture of the current machine.
     *
     * Note: The result is cached for the lifetime of the process.
     *
     * @api
     */
    public static function createFromGlobals(): ArchitectureInterface
    {
        static $arch = new DefaultArchitectureFactory()
            ->createArchitecture();

        return $arch;
    }

    /**
     * Translates a string value into the corresponding {@see Architecture}
     * case, if any. If there is no matching case defined,
     * it will return {@see null}.
     *
     * @api
     */
    public static function tryFrom(string $value): ?ArchitectureInterface
    {
        return self::CASES[\strtolower($value)] ?? null;
    }

    /**
     * Translates a string value into the corresponding {@see Architecture}
     * case, if any. If there is no matching case defined,
     * it will throw {@see \ValueError}.
     *
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): ArchitectureInterface
    {
        return self::tryFrom($value)
            ?? throw new \ValueError(\sprintf(
                '"%s" is not a valid backing value for enum-like %s',
                $value,
                self::class,
            ));
    }

    /**
     * Return a packed {@see array} of all cases in an enumeration,
     * in order of declaration.
     *
     * @api
     *
     * @return non-empty-list<ArchitectureInterface>
     */
    public static function cases(): array
    {
        return \array_values(\array_unique(self::CASES));
    }

    /**
     * Checks whether the name belongs to a predefined architecture.
     *
     * ```
     * Architecture::isBuiltin('x86_64'); // true
     * Architecture::isBuiltin('s390x');  // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $architecture): bool
    {
        return self::tryFromMachine($architecture) !== null;
    }

    /**
     * Returns the predefined architecture by its name,
     * or the custom one in case of the name is unknown.
     *
     * ```
     * Architecture::of('x86_64'); // Architecture::Amd64
     * Architecture::of('s390x');  // custom "s390x" architecture
     * ```
     *
     * @api
     *
     * @throws InvalidArchitectureException in case of the name is empty
     */
    public static function of(\Stringable|string $architecture): ArchitectureInterface
    {
        if ($architecture instanceof ArchitectureInterface) {
            return $architecture;
        }

        /**
         * The set of the created (and still referenced) architectures.
         *
         * Note: The value must not be the architecture itself, otherwise
         *       the entry keeps its own key alive until the cycle collection.
         *
         * @var \WeakMap<self, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $architecture;
        $known = self::tryFromMachine($name);

        if ($known !== null) {
            return $known;
        }

        $name = \strtolower($name);

        foreach ($created as $existing => $_) {
            if ($existing->name === $name) {
                return $existing;
            }
        }

        $created[$existing = new self($name)] = true;

        return $existing;
    }

    /**
     * Returns the predefined architecture by the machine name, which
     * (unlike the names of the cases) is an open set of values.
     */
    private static function tryFromMachine(string $name): ?ArchitectureInterface
    {
        $case = self::tryFrom($name);

        // The Linux name of the 32-bit ARM is the version, the profile
        // and the byte order (like "armv5tel", "armv7l" or "armv8b")
        if ($case === null && \preg_match('/^armv\d+[a-z]*$/i', $name) === 1) {
            return self::Arm;
        }

        return $case;
    }
}
