<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Component\CpuInfo\Factory\DefaultCentralProcessorFactory;

final readonly class CentralProcessor
{
    /**
     * @var list<InstructionSetInterface>
     */
    public array $instructionSets;

    /**
     * @param iterable<mixed, InstructionSetInterface> $instructionSets
     */
    public function __construct(
        public ArchitectureInterface $arch,
        /**
         * @var non-empty-string
         */
        public string $vendor,
        /**
         * @var non-empty-string
         */
        public string $name,
        /**
         * The number of physical CPU cores.
         *
         * @var int<1, max>
         */
        public int $cores = 1,
        /**
         * The number of logical CPU cores, which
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
     * @api
     */
    public static function createFromGlobals(): CentralProcessor
    {
        static $cpu = new DefaultCentralProcessorFactory()
            ->createCentralProcessor();

        return $cpu;
    }

    /**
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
