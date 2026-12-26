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
final readonly class EM64TDetector extends AMD64Detector
{
    public function detect(ExecutorInterface $executor): ?InstructionSetInterface
    {
        $detector = $executor->compile(
            signature: 'int32_t(*)()',
            code: "\x53"                     // push rbx
                . "\xB8\x00\x00\x00\x80"     // mov eax, 0x80000000
                . "\x0F\xA2"                 // cpuid (the maximum extended leaf)
                . "\x3D\x01\x00\x00\x80"     // cmp eax, 0x80000001
                . "\x72\x12"                 // jb fail
                . "\xB8\x01\x00\x00\x80"     // mov eax, 0x80000001
                . "\x0F\xA2"                 // cpuid
                . "\x31\xC0"                 // xor eax, eax
                . "\x0F\xBA\xE2\x1D"         // bt edx, 29 (LM)
                . "\x0F\x92\xC0"             // setc al
                . "\x5B"                     // pop rbx
                . "\xC3"                     // ret
                . "\x31\xC0"                 // fail: xor eax, eax
                . "\x5B"                     // pop rbx
                . "\xC3",                    // ret
        );

        if ($detector() === 1) {
            return InstructionSet::EM64T;
        }

        return null;
    }
}
