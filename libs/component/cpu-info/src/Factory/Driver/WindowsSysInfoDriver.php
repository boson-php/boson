<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Exception\InternalErrorException;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo\Kernel32;
use FFI\CData;
use FFI\Env\Runtime;
use FFI\Exception as FFIException;

/**
 * Counts the processors of all processor groups, so the result
 * is correct for the systems with more than 64 logical processors.
 */
final class WindowsSysInfoDriver implements
    ThreadsDriverInterface,
    CoresDriverInterface
{
    /**
     * The `LOGICAL_PROCESSOR_RELATIONSHIP::RelationProcessorCore`.
     */
    private const int RELATION_PROCESSOR_CORE = 0x00;

    /**
     * The group number to count the processors of all groups.
     */
    private const int ALL_PROCESSOR_GROUPS = 0xFFFF;

    private Kernel32 $kernel32 {
        get => $this->kernel32 ??= new Kernel32();
    }

    public function tryGetThreads(ArchitectureInterface $arch): ?int
    {
        if (!self::isAvailable()) {
            return null;
        }

        try {
            $threads = $this->kernel32->GetActiveProcessorCount(self::ALL_PROCESSOR_GROUPS);
        } catch (FFIException) {
            // The library is loaded lazily, on the first call
            return null;
        }

        if ($threads === 0) {
            return null;
        }

        return $threads;
    }

    public function tryGetCores(ArchitectureInterface $arch): ?int
    {
        if (!self::isAvailable()) {
            return null;
        }

        try {
            return $this->readCores();
        } catch (FFIException|InternalErrorException) {
            return null;
        }
    }

    /**
     * @return int<1, max>|null
     * @throws FFIException in case of the library cannot be loaded
     * @throws InternalErrorException in case of the system returns
     *         an invalid value
     */
    private function readCores(): ?int
    {
        $length = $this->kernel32->new('DWORD');

        // The first call returns the required buffer size
        $this->kernel32->GetLogicalProcessorInformationEx(self::RELATION_PROCESSOR_CORE, null, \FFI::addr($length));

        $size = self::toInt($length->cdata);

        if ($size === 0) {
            return null;
        }

        $buffer = $this->kernel32->new(\sprintf('uint8_t[%d]', $size));

        if (!$this->kernel32->GetLogicalProcessorInformationEx(self::RELATION_PROCESSOR_CORE, $buffer, \FFI::addr($length))) {
            return null;
        }

        return $this->countRecords($buffer, self::toInt($length->cdata));
    }

    /**
     * Each processor core is described by one variable-sized record.
     *
     * @return int<1, max>|null
     */
    private function countRecords(CData $buffer, int $length): ?int
    {
        $cores = 0;

        for ($offset = 0; $offset < $length; $offset += $recordSize) {
            $header = $this->kernel32->cast('RECORD_HEADER*', \FFI::addr($buffer[$offset]));

            $recordSize = self::toInt($header->Size);

            // Protects from the infinite loop on the broken data
            if ($recordSize === 0) {
                break;
            }

            ++$cores;
        }

        if ($cores === 0) {
            return null;
        }

        return $cores;
    }

    private static function isAvailable(): bool
    {
        return \PHP_OS_FAMILY === 'Windows' && Runtime::isAvailable();
    }

    /**
     * @throws InternalErrorException in case of the value is not an integer
     */
    private static function toInt(mixed $value): int
    {
        if (!\is_int($value)) {
            throw InternalErrorException::becauseNativeValueIsNotInteger('the DWORD', $value);
        }

        return $value;
    }
}
