<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\CpuId;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\InstructionSetInterface;
use Boson\Component\Pasm\Exception\PasmException;
use Boson\Component\Pasm\ExecutorInterface;
use FFI\Env\Exception\EnvironmentException;
use FFI\Exception as FFIException;

/**
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo\Factory\Driver
 */
interface DetectorInterface
{
    /**
     * Checks whether the detector can be executed on the given architecture
     * and on the machine of the current process.
     */
    public function isSupported(ArchitectureInterface $arch): bool;

    /**
     * Must be called only if the {@see isSupported()} returns {@see true}:
     * the machine code of another CPU architecture kills the process.
     *
     * @throws PasmException in case of the machine code cannot be executed
     * @throws EnvironmentException in case of FFI is not available
     * @throws FFIException in case of the system functions cannot be loaded
     */
    public function detect(ExecutorInterface $executor): ?InstructionSetInterface;
}
