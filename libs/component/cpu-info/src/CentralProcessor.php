<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo;

use Boson\Component\CpuInfo\Architecture\Factory\GlobalsArchitectureFactory;
use Boson\Component\CpuInfo\Factory\DefaultCentralProcessorFactory;

final readonly class CentralProcessor
{
    /**
     * Gets list of supported processor instructions
     *
     * @var list<InstructionSetInterface>
     */
    public array $instructionSets;

    /**
     * @param iterable<mixed, InstructionSetInterface> $instructionSets
     */
    public function __construct(
        /**
         * Gets current CPU architecture type
         */
        public ArchitectureInterface $arch,
        /**
         * Gets current CPU generic vendor name.
         *
         * @var non-empty-string
         */
        public string $vendor,
        /**
         * Gets current CPU name.
         *
         * @var non-empty-string|null
         */
        public ?string $name = null,
        /**
         * Gets the number of physical CPU cores.
         *
         * @var int<1, max>
         */
        public int $cores = 1,
        /**
         * Gets the number of logical CPU cores.
         *
         * Note: The number of logical cores can be equal to or greater
         *       than the number of physical cores ({@see $cores}).
         *
         * @var int<1, max>
         */
        public int $threads = 1,
        iterable $instructionSets = [],
    ) {
        $this->instructionSets = \iterator_to_array($instructionSets, false);
    }

    /**
     * Detects the CPU of the current machine using the default drivers,
     * the unavailable information is replaced with the defaults.
     *
     * The result is detected once and cached for the lifetime of the
     * process, so the "BOSON_CPU_*" environment variables must be set
     * before the first call.
     *
     * @api
     */
    public static function createFromGlobals(): CentralProcessor
    {
        static $cpu = new DefaultCentralProcessorFactory(new GlobalsArchitectureFactory())
            ->createCentralProcessor();

        return $cpu;
    }

    /**
     * Checks if this CPU supports the given instruction set.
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
