<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Component\CpuInfo\Factory\DefaultCentralProcessorFactory;

/**
 * Information about a central processor.
 */
final readonly class CentralProcessor
{
    /**
     * Gets the list of supported instruction sets.
     *
     * @var list<InstructionSetInterface>
     */
    public array $instructionSets;

    /**
     * @param iterable<mixed, InstructionSetInterface> $instructionSets
     */
    public function __construct(
        /**
         * Gets the CPU architecture.
         */
        public ArchitectureInterface $arch,
        /**
         * Gets the CPU vendor name.
         *
         * @var non-empty-string
         */
        public string $vendor,
        /**
         * Gets the CPU name.
         *
         * @var non-empty-string
         */
        public string $name,
        /**
         * Gets the number of physical CPU cores.
         *
         * @var int<1, max>
         */
        public int $cores = 1,
        /**
         * Gets the number of logical CPU cores, which
         * is not less than the number of {@see $cores}.
         *
         * @var int<1, max>
         */
        public int $threads = 1,
        iterable $instructionSets = [],
    ) {
        $this->instructionSets = \iterator_to_array($instructionSets, false);
    }

    /**
     * Returns the CPU of the current machine.
     *
     * Note: The result is cached for the lifetime of the process.
     *
     * @api
     */
    public static function createFromGlobals(): CentralProcessor
    {
        static $cpu = new DefaultCentralProcessorFactory()
            ->createCentralProcessor();

        return $cpu;
    }

    /**
     * Checks whether the CPU supports the given instruction set.
     *
     * @api
     */
    public function isSupports(InstructionSetInterface $instructionSet): bool
    {
        return \array_any(
            $this->instructionSets,
            static fn(InstructionSetInterface $supported): bool => $supported->equals($instructionSet),
        );
    }
}
