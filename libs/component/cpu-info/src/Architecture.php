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
     * Creates the architecture with the given name and parent.
     *
     * ```
     * new Architecture('x32', parent: Architecture::Amd64);
     * ```
     *
     * @throws InvalidArchitectureException in case of the name is empty
     */
    public function __construct(string $name, ?ArchitectureInterface $parent = null)
    {
        if ($name === '') {
            throw InvalidArchitectureException::becauseNameIsEmpty();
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
        'x86' => self::x86,
        'amd64' => self::Amd64,
        'aarch64' => self::Arm64,
        'arm' => self::Arm,
        'mips' => self::Mips,
        'mips64' => self::Mips64,
        'ppc' => self::PowerPc,
        'ppc64' => self::PowerPc64,
        'riscv32' => self::RiscV32,
        'riscv64' => self::RiscV64,
        'sparc' => self::Sparc,
        'sparc64' => self::Sparc64,
        'ia64' => self::Itanium,
    ];

    /**
     * @var non-empty-array<non-empty-lowercase-string, ArchitectureInterface>
     */
    private const array ALIASES = [
        'i386' => self::x86,
        'i486' => self::x86,
        'i586' => self::x86,
        'i686' => self::x86,
        'ia32' => self::x86,
        'x64' => self::Amd64,
        'x86_64' => self::Amd64,
        'arm64' => self::Arm64,
        'arm64ilp32' => self::Arm64,
        'aarch64_be' => self::Arm64,
        'armel' => self::Arm,
        'armhf' => self::Arm,
        'mipsel' => self::Mips,
        'mips64el' => self::Mips64,
        'powerpc' => self::PowerPc,
        'powerpcspe' => self::PowerPc,
        'ppc64el' => self::PowerPc64,
        'ppc64le' => self::PowerPc64,
    ];

    /**
     * Returns the architecture of the current machine.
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
     * @api
     */
    public static function tryFrom(string $value): ?ArchitectureInterface
    {
        return self::CASES[$value] ?? null;
    }

    /**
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
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the name or the alias belongs
     * to a predefined architecture.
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
        return self::tryFromAlias($architecture) !== null;
    }

    /**
     * Returns the architecture by its name or alias. The same name
     * is the same architecture.
     *
     * ```
     * assert(Architecture::of('x86_64') === Architecture::Amd64);
     * assert(Architecture::of('s390x') === Architecture::of('S390X'));
     * ```
     *
     * A custom architecture may be defined by the function:
     *
     * ```
     * $arch = Architecture::of('x32', static fn(Architecture $base) => new Architecture(
     *     name: $base->name,
     *     parent: Architecture::Amd64,
     * ));
     * ```
     *
     * @api
     *
     * @param (\Closure(self): ArchitectureInterface)|null $otherwise defines
     *        the architecture which is neither predefined nor defined yet
     *
     * @throws InvalidArchitectureException in case of the name is empty
     */
    public static function of(\Stringable|string $architecture, ?\Closure $otherwise = null): ArchitectureInterface
    {
        if ($architecture instanceof ArchitectureInterface) {
            return $architecture;
        }

        /**
         * Note: The value must not be the architecture itself, otherwise
         *       the entry keeps its own key alive until the cycle collection.
         *
         * @var \WeakMap<ArchitectureInterface, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $architecture;
        $known = self::tryFromAlias($name);

        if ($known !== null) {
            return $known;
        }

        $name = \strtolower($name);

        foreach ($created as $existing => $_) {
            if ($existing->name === $name) {
                return $existing;
            }
        }

        $created[$result = self::create(new self($name), $otherwise)] = true;

        return $result;
    }

    /**
     * @param (\Closure(self): ArchitectureInterface)|null $otherwise
     */
    private static function create(self $base, ?\Closure $otherwise): ArchitectureInterface
    {
        if ($otherwise === null) {
            return $base;
        }

        return $otherwise($base);
    }

    /**
     * Returns the predefined architecture by its case-insensitive
     * name or alias.
     */
    private static function tryFromAlias(string $name): ?ArchitectureInterface
    {
        $name = \strtolower($name);

        $case = self::tryFrom($name)
            ?? self::ALIASES[$name]
            ?? null;

        // The Linux name of the 32-bit ARM is the version, the profile
        // and the byte order (like "armv5tel", "armv7l" or "armv8b")
        if ($case === null && \preg_match('/^armv\d+[a-z]*$/', $name) === 1) {
            return self::Arm;
        }

        return $case;
    }
}
