<?php

declare(strict_types=1);

namespace Boson\Component\Pasm\Tests\Stub;

/**
 * Machine code of the test functions for the current architecture,
 * x86-64 (both calling conventions) and AArch64 are supported.
 */
final readonly class MachineCode
{
    public const string X86_64 = 'x86-64';

    public const string AARCH64 = 'aarch64';

    /**
     * ```
     * ret
     * ```
     */
    private const string X86_64_RET = "\xC3";

    /**
     * ```
     * nop
     * ```
     */
    private const string X86_64_NOP = "\x90";

    /**
     * ```
     * ret
     * ```
     */
    private const string AARCH64_RET = "\xC0\x03\x5F\xD6";

    /**
     * ```
     * nop
     * ```
     */
    private const string AARCH64_NOP = "\x1F\x20\x03\xD5";

    /**
     * @return self::X86_64|self::AARCH64|null
     */
    public static function getArchitecture(): ?string
    {
        if (\PHP_INT_SIZE !== 8) {
            return null;
        }

        return match (\strtolower(\php_uname('m'))) {
            'amd64', 'x64', 'x86_64' => self::X86_64,
            'arm64', 'aarch64' => self::AARCH64,
            default => null,
        };
    }

    /**
     * `int32_t(*)()` returning the given constant.
     *
     * ```
     * mov eax, $value      ; x86-64
     * mov w0, #$value      ; AArch64
     * ret
     * ```
     *
     * @param int<0, 65535> $value
     */
    public static function returnConstant(int $value): string
    {
        if (self::getArchitecture() === self::AARCH64) {
            return \pack('V', 0x5280_0000 | ($value << 5)) . self::AARCH64_RET;
        }

        return "\xB8" . \pack('V', $value) . self::X86_64_RET;
    }

    /**
     * `int32_t(*)(int32_t)` returning its argument.
     *
     * ```
     * mov eax, ecx         ; x86-64, Microsoft x64
     * mov eax, edi         ; x86-64, System V AMD64
     * ret                  ; AArch64, the argument and the result are in w0
     * ```
     */
    public static function returnArgument(): string
    {
        return self::select(
            aarch64: self::AARCH64_RET,
            win64: "\x89\xC8" . self::X86_64_RET,
            sysv: "\x89\xF8" . self::X86_64_RET,
        );
    }

    /**
     * `int64_t(*)(int64_t)` returning its argument.
     *
     * ```
     * mov rax, rcx         ; x86-64, Microsoft x64
     * mov rax, rdi         ; x86-64, System V AMD64
     * ret                  ; AArch64, the argument and the result are in x0
     * ```
     */
    public static function return64BitArgument(): string
    {
        return self::select(
            aarch64: self::AARCH64_RET,
            win64: "\x48\x89\xC8" . self::X86_64_RET,
            sysv: "\x48\x89\xF8" . self::X86_64_RET,
        );
    }

    /**
     * `int32_t(*)(int32_t, int32_t)` returning the sum of its arguments.
     *
     * ```
     * lea eax, [rcx + rdx] ; x86-64, Microsoft x64
     * lea eax, [rdi + rsi] ; x86-64, System V AMD64
     * add w0, w0, w1       ; AArch64
     * ret
     * ```
     */
    public static function returnSum(): string
    {
        return self::select(
            aarch64: "\x00\x00\x01\x0B" . self::AARCH64_RET,
            win64: "\x8D\x04\x11" . self::X86_64_RET,
            sysv: "\x8D\x04\x37" . self::X86_64_RET,
        );
    }

    /**
     * `double(*)(double)` or `void(*)()` doing nothing: the floating point
     * argument and the result are in the same register (`xmm0` or `d0`)
     * in every supported calling convention.
     *
     * ```
     * ret
     * ```
     */
    public static function return(): string
    {
        return self::select(
            aarch64: self::AARCH64_RET,
            win64: self::X86_64_RET,
            sysv: self::X86_64_RET,
        );
    }

    /**
     * Prepends the code with the no-op instructions of at least
     * the given size, so the code spans several memory pages.
     *
     * @param int<0, max> $size
     */
    public static function withPadding(string $code, int $size): string
    {
        if (self::getArchitecture() === self::AARCH64) {
            return \str_repeat(self::AARCH64_NOP, \intdiv($size, 4) + 1) . $code;
        }

        return \str_repeat(self::X86_64_NOP, $size) . $code;
    }

    private static function select(string $aarch64, string $win64, string $sysv): string
    {
        if (self::getArchitecture() === self::AARCH64) {
            return $aarch64;
        }

        if (\PHP_OS_FAMILY === 'Windows') {
            return $win64;
        }

        return $sysv;
    }
}
