<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\Pasm\Exception\PasmException;
use Boson\Component\Pasm\ExecutorInterface;
use FFI\Env\Exception\EnvironmentException;
use FFI\Exception as FFIException;

/**
 * Reads the vendor (like "GenuineIntel") of the CPUID leaf 0, which
 * is the 12 characters of the EBX, EDX and ECX registers.
 *
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class VendorDetector
{
    /**
     * push rbx; xor eax, eax; cpuid
     */
    private const string CPUID_LEAF_0 = "\x53\x31\xC0\x0F\xA2";

    /**
     * pop rbx; ret
     */
    private const string RETURN = "\x5B\xC3";

    /**
     * The registers of the vendor in the order of its characters.
     *
     * @var list<non-empty-string>
     */
    private const array REGISTERS = [
        "\x89\xD8", // mov eax, ebx
        "\x89\xD0", // mov eax, edx
        "\x89\xC8", // mov eax, ecx
    ];

    public function isSupported(ArchitectureInterface $arch): bool
    {
        return NativeAmd64::isSupported($arch);
    }

    /**
     * Must be called only if the {@see isSupported()} returns {@see true}:
     * the machine code of another CPU architecture kills the process.
     *
     * @return non-empty-string|null
     * @throws PasmException in case of the machine code cannot be executed
     * @throws EnvironmentException in case of FFI is not available
     * @throws FFIException in case of the system functions cannot be loaded
     */
    public function detect(ExecutorInterface $executor): ?string
    {
        $vendor = '';

        foreach (self::REGISTERS as $register) {
            $read = $executor->compile(
                signature: 'int32_t(*)()',
                code: self::CPUID_LEAF_0 . $register . self::RETURN,
            );

            $vendor .= \pack('V', self::toInt($read()));
        }

        // The vendor is the printable ASCII characters
        if (\preg_match('/^[\x20-\x7E]+$/', $vendor) !== 1) {
            return null;
        }

        $vendor = \trim($vendor);

        if ($vendor === '') {
            return null;
        }

        return $vendor;
    }

    private static function toInt(mixed $value): int
    {
        if (!\is_int($value)) {
            return 0;
        }

        return $value;
    }
}
