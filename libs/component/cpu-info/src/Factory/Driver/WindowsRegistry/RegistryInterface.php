<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry;

/**
 * Reads the values of a Windows registry key.
 *
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\CpuInfo
 */
interface RegistryInterface
{
    /**
     * Returns an empty string if the value cannot be read.
     *
     * @param non-empty-string $name
     */
    public function readString(string $name): string;
}
