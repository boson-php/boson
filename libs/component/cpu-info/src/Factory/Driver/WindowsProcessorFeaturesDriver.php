<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo\Kernel32ProcessorFeatures;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfo\ProcessorFeaturesInterface;
use Boson\Component\CpuInfo\InstructionSet;

/**
 * Reads the instruction sets of the ARM processors of Windows.
 */
final readonly class WindowsProcessorFeaturesDriver implements InstructionSetsDriverInterface
{
    /**
     * The "PF_*" constants of the "winnt.h".
     *
     * @var array<int<0, 4294967295>, non-empty-string>
     */
    private const array ARM_FEATURES = [
        19 => 'neon',   // PF_ARM_NEON_INSTRUCTIONS_AVAILABLE
        30 => 'aes',    // PF_ARM_V8_CRYPTO_INSTRUCTIONS_AVAILABLE
        31 => 'crc32',  // PF_ARM_V8_CRC32_INSTRUCTIONS_AVAILABLE
        46 => 'sve',    // PF_ARM_SVE_INSTRUCTIONS_AVAILABLE
        47 => 'sve2',   // PF_ARM_SVE2_INSTRUCTIONS_AVAILABLE
    ];

    public function __construct(
        /**
         * @internal the source of the values is replaceable for the testing purposes only
         */
        private ProcessorFeaturesInterface $features = new Kernel32ProcessorFeatures(),
    ) {}

    public function tryGetInstructionSets(ArchitectureInterface $arch): ?iterable
    {
        if (!$arch->is(Architecture::Arm)) {
            return null;
        }

        $result = [];

        foreach (self::ARM_FEATURES as $feature => $name) {
            $present = $this->features->isPresent($feature);

            // The features cannot be checked on other systems
            if ($present === null) {
                return null;
            }

            if ($present) {
                $result[] = InstructionSet::from($name);
            }
        }

        return $result;
    }
}
