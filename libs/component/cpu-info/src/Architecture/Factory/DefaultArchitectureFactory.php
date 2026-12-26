<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture\Factory;

use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Creates the CPU architecture of the current machine.
 */
final readonly class DefaultArchitectureFactory implements ArchitectureFactoryInterface
{
    private ArchitectureFactoryInterface $default;

    public function __construct()
    {
        $this->default = EnvArchitectureFactory::createForOverrideEnvVariables(
            delegate: new GenericArchitectureFactory(),
        );
    }

    public function createArchitecture(): ArchitectureInterface
    {
        return $this->default->createArchitecture();
    }
}
