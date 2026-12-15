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
final readonly class SSE42Detector extends AMD64Detector
{
    public function detect(ExecutorInterface $executor): ?InstructionSetInterface
    {
        $detector = $executor->compile(
            signature: 'int32_t(*)()',
            code: "\x53"                     // push rbx
                . "\xB8\x01\x00\x00\x00"     // mov eax, 0x1
                . "\x0F\xA2"                 // cpuid
                . "\x31\xC0"                 // xor eax, eax
                . "\x0F\xBA\xE1\x14"         // bt ecx, 20 (SSE4.2)
                . "\x0F\x92\xC0"             // setc al
                . "\x5B"                     // pop rbx
                . "\xC3",                    // ret
        );

        if ($detector() === 1) {
            return InstructionSet::SSE4_2;
        }

        return null;
    }
}
