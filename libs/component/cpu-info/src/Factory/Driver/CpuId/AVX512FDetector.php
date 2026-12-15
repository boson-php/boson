<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\InstructionSet;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\Pasm\ExecutorInterface;

/**
 * @internal this is an internal library class, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
final readonly class AVX512FDetector extends AMD64Detector
{
    /**
     * XCR0 bits of the XMM, YMM, opmask, ZMM_Hi256 and Hi16_ZMM states.
     */
    private const int AVX512_STATE = 0xE6;

    /**
     * XCR0 bits of the XMM and YMM states: macOS enables the AVX-512
     * states of the thread lazily, on the first AVX-512 instruction.
     */
    private const int AVX512_STATE_DARWIN = 0x06;

    public function detect(ExecutorInterface $executor): ?InstructionSetInterface
    {
        $state = \pack('V', self::AVX512_STATE);

        if (\PHP_OS_FAMILY === 'Darwin') {
            $state = \pack('V', self::AVX512_STATE_DARWIN);
        }

        $detector = $executor->compile(
            signature: 'int32_t(*)()',
            code: "\x53"                         // push rbx
                . "\x31\xC0"                     // xor eax, eax
                . "\x0F\xA2"                     // cpuid (the maximum leaf)
                . "\x83\xF8\x07"                 // cmp eax, 0x7
                . "\x72\x3A"                     // jb fail
                . "\xB8\x01\x00\x00\x00"         // mov eax, 0x1
                . "\x0F\xA2"                     // cpuid
                . "\x81\xE1\x00\x00\x00\x18"     // and ecx, 0x18000000 (OSXSAVE | AVX)
                . "\x81\xF9\x00\x00\x00\x18"     // cmp ecx, 0x18000000
                . "\x75\x25"                     // jne fail
                . "\x31\xC9"                     // xor ecx, ecx
                . "\x0F\x01\xD0"                 // xgetbv (XCR0)
                . "\x25" . $state                // and eax, state
                . "\x3D" . $state                // cmp eax, state
                . "\x75\x14"                     // jne fail
                . "\xB8\x07\x00\x00\x00"         // mov eax, 0x7
                . "\x31\xC9"                     // xor ecx, ecx
                . "\x0F\xA2"                     // cpuid
                . "\x31\xC0"                     // xor eax, eax
                . "\x0F\xBA\xE3\x10"             // bt ebx, 16 (AVX512F)
                . "\x0F\x92\xC0"                 // setc al
                . "\x5B"                         // pop rbx
                . "\xC3"                         // ret
                . "\x31\xC0"                     // fail: xor eax, eax
                . "\x5B"                         // pop rbx
                . "\xC3",                        // ret
        );

        if ($detector() === 1) {
            return InstructionSet::AVX512F;
        }

        return null;
    }
}
