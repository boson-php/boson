<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture\Factory;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Creates the CPU architecture from the machine type.
 */
final readonly class GenericArchitectureFactory implements ArchitectureFactoryInterface
{
    /**
     * The name of the architecture whose machine type is unknown.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_ARCH_NAME = 'Unknown';

    public function __construct(
        /**
         * @var non-empty-string
         */
        private string $default = self::DEFAULT_ARCH_NAME,
        /**
         * The machine type, like the {@see php_uname()} "m" mode.
         */
        private ?string $machine = null,
    ) {}

    public function createArchitecture(): ArchitectureInterface
    {
        $name = $this->machine ?? \php_uname('m');

        if ($name === '') {
            $name = $this->default;
        }

        // An architecture unknown to the library (like "s390x")
        // is a valid architecture of the machine
        return Architecture::of($name);
    }
}
