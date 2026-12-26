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
final readonly class AVX2Detector extends AMD64Detector
{
    public function detect(ExecutorInterface $executor): ?InstructionSetInterface
    {
        $detector = $executor->compile(
            signature: 'int32_t(*)()',
            code: "\x53"                         // push rbx
                . "\x31\xC0"                     // xor eax, eax
                . "\x0F\xA2"                     // cpuid (the maximum leaf)
                . "\x83\xF8\x07"                 // cmp eax, 0x7
                . "\x72\x36"                     // jb fail
                . "\xB8\x01\x00\x00\x00"         // mov eax, 0x1
                . "\x0F\xA2"                     // cpuid
                . "\x81\xE1\x00\x00\x00\x18"     // and ecx, 0x18000000 (OSXSAVE | AVX)
                . "\x81\xF9\x00\x00\x00\x18"     // cmp ecx, 0x18000000
                . "\x75\x21"                     // jne fail
                . "\x31\xC9"                     // xor ecx, ecx
                . "\x0F\x01\xD0"                 // xgetbv (XCR0)
                . "\x83\xE0\x06"                 // and eax, 0x6 (XMM | YMM state)
                . "\x83\xF8\x06"                 // cmp eax, 0x6
                . "\x75\x14"                     // jne fail
                . "\xB8\x07\x00\x00\x00"         // mov eax, 0x7
                . "\x31\xC9"                     // xor ecx, ecx
                . "\x0F\xA2"                     // cpuid
                . "\x31\xC0"                     // xor eax, eax
                . "\x0F\xBA\xE3\x05"             // bt ebx, 5 (AVX2)
                . "\x0F\x92\xC0"                 // setc al
                . "\x5B"                         // pop rbx
                . "\xC3"                         // ret
                . "\x31\xC0"                     // fail: xor eax, eax
                . "\x5B"                         // pop rbx
                . "\xC3",                        // ret
        );

        if ($detector() === 1) {
            return InstructionSet::AVX2;
        }

        return null;
    }
}
