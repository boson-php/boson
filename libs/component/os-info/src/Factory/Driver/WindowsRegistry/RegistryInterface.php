<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver\WindowsRegistry;

/**
 * Reads the values of a Windows registry key.
 *
 * @internal this is an internal library interface, please do not use it in your code
 * @psalm-internal Boson\Component\OsInfo
 */
interface RegistryInterface
{
    /**
     * Returns an empty string if the value cannot be read.
     *
     * @param non-empty-string $name
     */
    public function readString(string $name): string;

    /**
     * Returns zero if the value cannot be read.
     *
     * @param non-empty-string $name
     *
     * @return int<0, max>
     */
    public function readDword(string $name): int;
}
