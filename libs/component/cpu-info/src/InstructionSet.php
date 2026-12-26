<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Component\CpuInfo\Exception\InvalidInstructionSetException;
use Boson\Component\CpuInfo\InstructionSet\InstructionSetImpl;

require_once __DIR__ . '/InstructionSet/constants.php';

/**
 * Implements enum-like structure representing predefined CPU instruction sets.
 *
 * Note: Impossible to implement via native PHP enum due to lack of support
 *       for properties: https://externals.io/message/126332
 */
final readonly class InstructionSet implements InstructionSetInterface
{
    use InstructionSetImpl;

    /**
     * Creates the instruction set with the given name.
     *
     * ```
     * new InstructionSet('altivec');
     * ```
     *
     * @throws InvalidInstructionSetException in case of the name is empty
     */
    public function __construct(string $name)
    {
        if ($name === '') {
            throw InvalidInstructionSetException::becauseNameIsEmpty();
        }

        $this->name = \strtolower($name);
    }

    /**
     * MultiMedia eXtensions instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface MMX = InstructionSet\MMX;

    /**
     * Streaming SIMD Extensions instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSE = InstructionSet\SSE;

    /**
     * Streaming SIMD Extensions 2 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSE2 = InstructionSet\SSE2;

    /**
     * Streaming SIMD Extensions 3 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSE3 = InstructionSet\SSE3;

    /**
     * Supplemental Streaming SIMD Extensions 3 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSSE3 = InstructionSet\SSSE3;

    /**
     * Streaming SIMD Extensions 4.1 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSE4_1 = InstructionSet\SSE4_1;

    /**
     * Streaming SIMD Extensions 4.2 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SSE4_2 = InstructionSet\SSE4_2;

    /**
     * Fused Multiply-Add 3 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface FMA3 = InstructionSet\FMA3;

    /**
     * Advanced Vector Extensions instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface AVX = InstructionSet\AVX;

    /**
     * Advanced Vector Extensions 2 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface AVX2 = InstructionSet\AVX2;

    /**
     * Advanced Vector Extensions 512 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface AVX512F = InstructionSet\AVX512F;

    /**
     * Advanced Encryption Standard instruction set (the AES-NI of x86
     * or the AES of the ARMv8 Cryptographic Extension)
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface AES = InstructionSet\AES;

    /**
     * Intel Extended Memory 64 Technology (EM64T) instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface EM64T = InstructionSet\EM64T;

    /**
     * Population Count (POPCNT) instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface POPCNT = InstructionSet\POPCNT;

    /**
     * Half-Precision Floating-Point Conversion (F16C) instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface F16C = InstructionSet\F16C;

    /**
     * ARM Advanced SIMD (NEON) instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface NEON = InstructionSet\NEON;

    /**
     * ARM Scalable Vector Extension instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SVE = InstructionSet\SVE;

    /**
     * ARM Scalable Vector Extension 2 instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface SVE2 = InstructionSet\SVE2;

    /**
     * ARMv8 CRC32 checksum instruction set
     *
     * @noinspection PhpUndefinedConstantInspection
     */
    public const InstructionSetInterface CRC32 = InstructionSet\CRC32;

    /**
     * @var non-empty-array<non-empty-lowercase-string, InstructionSetInterface>
     */
    private const array CASES = [
        'mmx' => self::MMX,
        'sse' => self::SSE,
        'sse2' => self::SSE2,
        'sse3' => self::SSE3,
        'ssse3' => self::SSSE3,
        'sse4.1' => self::SSE4_1,
        'sse4.2' => self::SSE4_2,
        'fma3' => self::FMA3,
        'avx' => self::AVX,
        'avx2' => self::AVX2,
        'avx512f' => self::AVX512F,
        'aes' => self::AES,
        'em64t' => self::EM64T,
        'popcnt' => self::POPCNT,
        'f16c' => self::F16C,
        'neon' => self::NEON,
        'sve' => self::SVE,
        'sve2' => self::SVE2,
        'crc32' => self::CRC32,
    ];

    /**
     * @var non-empty-array<non-empty-lowercase-string, InstructionSetInterface>
     */
    private const array ALIASES = [
        'pni' => self::SSE3,
        'sse4_1' => self::SSE4_1,
        'sse4_2' => self::SSE4_2,
        'fma' => self::FMA3,
        'asimd' => self::NEON,
        'advsimd' => self::NEON,
    ];

    /**
     * @api
     */
    public static function tryFrom(string $value): ?InstructionSetInterface
    {
        return self::CASES[$value] ?? null;
    }

    /**
     * @api
     *
     * @throws \ValueError if there is no matching case defined
     */
    public static function from(string $value): InstructionSetInterface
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
     * @return non-empty-list<InstructionSetInterface>
     */
    public static function cases(): array
    {
        return \array_values(self::CASES);
    }

    /**
     * Checks whether the name or the alias belongs
     * to a predefined instruction set.
     *
     * ```
     * InstructionSet::isBuiltin('avx2');    // true
     * InstructionSet::isBuiltin('altivec'); // false
     * ```
     *
     * @api
     */
    public static function isBuiltin(string $instructionSet): bool
    {
        return self::tryFromAlias($instructionSet) !== null;
    }

    /**
     * Returns the instruction set by its name or alias. The same name
     * is the same instruction set.
     *
     * ```
     * assert(InstructionSet::of('avx2') === InstructionSet::AVX2);
     * assert(InstructionSet::of('altivec') === InstructionSet::of('AltiVec'));
     * ```
     *
     * A custom instruction set may be defined by the function:
     *
     * ```
     * $set = InstructionSet::of('altivec', static fn(InstructionSet $base) => new MyInstructionSet(
     *     name: $base->name,
     * ));
     * ```
     *
     * @api
     *
     * @param (\Closure(self): InstructionSetInterface)|null $otherwise defines
     *        the instruction set which is neither predefined nor defined yet
     *
     * @throws InvalidInstructionSetException in case of the name is empty
     */
    public static function of(\Stringable|string $instructionSet, ?\Closure $otherwise = null): InstructionSetInterface
    {
        if ($instructionSet instanceof InstructionSetInterface) {
            return $instructionSet;
        }

        /**
         * Note: The value must not be the instruction set itself, otherwise
         *       the entry keeps its own key alive until the cycle collection.
         *
         * @var \WeakMap<InstructionSetInterface, true> $created
         */
        static $created = new \WeakMap();

        $name = (string) $instructionSet;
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
     * @param (\Closure(self): InstructionSetInterface)|null $otherwise
     */
    private static function create(self $base, ?\Closure $otherwise): InstructionSetInterface
    {
        if ($otherwise === null) {
            return $base;
        }

        return $otherwise($base);
    }

    /**
     * Returns the predefined instruction set by its case-insensitive
     * name or alias.
     */
    private static function tryFromAlias(string $name): ?InstructionSetInterface
    {
        $name = \strtolower($name);

        return self::tryFrom($name)
            ?? self::ALIASES[$name]
            ?? null;
    }
}
