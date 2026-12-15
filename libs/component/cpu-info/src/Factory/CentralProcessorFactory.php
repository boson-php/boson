<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory;

use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\Driver\CoresDriverInterface;
use Boson\Component\CpuInfo\Factory\Driver\InstructionSetsDriverInterface;
use Boson\Component\CpuInfo\Factory\Driver\NameDriverInterface;
use Boson\Component\CpuInfo\Factory\Driver\ThreadsDriverInterface;
use Boson\Component\CpuInfo\Factory\Driver\VendorDriverInterface;
use Boson\Component\CpuInfo\InstructionSetInterface;

/**
 * Creates the CPU information from the values provided by the drivers.
 */
final readonly class CentralProcessorFactory implements CentralProcessorFactoryInterface
{
    /**
     * The vendor of the CPU whose real vendor is unknown.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_UNKNOWN_VENDOR = 'unknown';

    /**
     * The name of the CPU whose real name is unknown, like "Generic amd64".
     *
     * @var non-empty-string
     */
    private const string GENERIC_NAME_TEMPLATE = 'Generic %s';

    /**
     * The drivers in the order of their priority.
     *
     * @var list<object>
     */
    private array $drivers;

    /**
     * @param iterable<mixed, object> $drivers
     */
    public function __construct(
        private ArchitectureFactoryInterface $architectureFactory,
        iterable $drivers = [],
        /**
         * @var non-empty-string
         */
        private string $unknownVendor = self::DEFAULT_UNKNOWN_VENDOR,
    ) {
        $this->drivers = \iterator_to_array($drivers, false);
    }

    public function createCentralProcessor(): CentralProcessor
    {
        $arch = $this->architectureFactory->createArchitecture();

        $detectedCores = $this->getCores($arch);

        // The unknown count is equal to the known one, so the CPU is not
        // underestimated (like the vCPUs of a virtual machine)
        [$threads, $threadsPriority] = $this->getThreads($arch)
            ?? [$detectedCores[0] ?? 1, \PHP_INT_MAX];
        [$cores, $coresPriority] = $detectedCores ?? [$threads, \PHP_INT_MAX];

        // Each core runs at least one thread, so in case of the values
        // conflict, the one of the driver with the higher priority wins
        if ($threads < $cores && $coresPriority < $threadsPriority) {
            $threads = $cores;
        }

        $cores = \min($cores, $threads);

        return new CentralProcessor(
            arch: $arch,
            vendor: $this->getVendor($arch),
            name: $this->getName($arch),
            cores: $cores,
            threads: $threads,
            instructionSets: $this->getInstructionSets($arch),
        );
    }

    /**
     * Returns the first non-null result of the drivers.
     *
     * @template TResult of mixed
     *
     * @param \Closure(object):(TResult|null) $detect
     *
     * @return TResult|null
     */
    private function first(\Closure $detect): mixed
    {
        return $this->firstWithPriority($detect)[0] ?? null;
    }

    /**
     * Returns the first non-null result of the drivers along with the
     * priority of its driver (the lower value is the higher priority).
     *
     * @template TResult of mixed
     *
     * @param \Closure(object):(TResult|null) $detect
     *
     * @return array{TResult, int<0, max>}|null
     */
    private function firstWithPriority(\Closure $detect): ?array
    {
        foreach ($this->drivers as $priority => $driver) {
            $result = $detect($driver);

            if ($result !== null) {
                return [$result, $priority];
            }
        }

        return null;
    }

    /**
     * @return non-empty-string
     */
    private function getVendor(ArchitectureInterface $arch): string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof VendorDriverInterface
            ? $driver->tryGetVendor($arch)
            : null) ?? $this->unknownVendor;
    }

    /**
     * @return non-empty-string
     */
    private function getName(ArchitectureInterface $arch): string
    {
        return $this->tryGetName($arch)
            ?? \sprintf(self::GENERIC_NAME_TEMPLATE, $arch->name);
    }

    /**
     * @return non-empty-string|null
     */
    private function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof NameDriverInterface
            ? $driver->tryGetName($arch)
            : null);
    }

    /**
     * @return array{int<1, max>, int<0, max>}|null
     */
    private function getCores(ArchitectureInterface $arch): ?array
    {
        return $this->firstWithPriority(static fn(object $driver): ?int => $driver instanceof CoresDriverInterface
            ? $driver->tryGetCores($arch)
            : null);
    }

    /**
     * @return array{int<1, max>, int<0, max>}|null
     */
    private function getThreads(ArchitectureInterface $arch): ?array
    {
        return $this->firstWithPriority(static fn(object $driver): ?int => $driver instanceof ThreadsDriverInterface
            ? $driver->tryGetThreads($arch)
            : null);
    }

    /**
     * @return iterable<array-key, InstructionSetInterface>
     */
    private function getInstructionSets(ArchitectureInterface $arch): iterable
    {
        return $this->first(static fn(object $driver): ?iterable => $driver instanceof InstructionSetsDriverInterface
            ? $driver->tryGetInstructionSets($arch)
            : null) ?? [];
    }
}
