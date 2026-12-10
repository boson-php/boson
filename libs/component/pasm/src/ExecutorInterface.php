<?php

declare(strict_types=1);

namespace Boson\Component\Pasm;

use Boson\Component\Pasm\Exception\InternalErrorException;
use Boson\Component\Pasm\Exception\NoAvailableDriverException;
use FFI\Env\Exception\EnvironmentException;
use FFI\ParserException;

/**
 * Interface for components capable of compiling assembly (machine) code
 */
interface ExecutorInterface
{
    /**
     * Compiles the given assembly code and returns an executable callable.
     *
     * ```
     * $cpuid = $executor->compile('int32_t(*)()',
     *      code: "\x53"                 // push rbx (callee-saved, cpuid overwrites it)
     *          . "\xB8\x01\x00\x00\x00" // mov eax, 0x1
     *          . "\x0F\xA2"             // cpuid
     *          . "\x5B"                 // pop rbx
     *          . "\xC3"                 // ret
     * );
     *
     * $eax = $cpuid();
     *
     * echo "\nstepping: " . ($eax & 0x0F);
     * echo "\nmodel: "    . (($eax >> 4) & 0x0F);
     * echo "\nfamily: "   . (($eax >> 8) & 0x0F);
     * ```
     *
     * @param non-empty-string $signature
     * @param non-empty-string $code
     *
     * @return callable(mixed...):mixed
     * @throws NoAvailableDriverException in case of no available driver found
     * @throws InternalErrorException in case of the memory for the code
     *         cannot be allocated or made executable
     * @throws EnvironmentException in case of the FFI extension
     *         is not available
     * @throws ParserException in case of the signature is not a valid
     *         C function pointer type
     */
    public function compile(string $signature, string $code): callable;
}
