<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory;

use Boson\Component\CpuInfo\Architecture\Factory\ArchitectureFactoryInterface;
use Boson\Component\CpuInfo\Architecture\Factory\DefaultArchitectureFactory;
use Boson\Component\CpuInfo\CentralProcessor;
use Boson\Component\CpuInfo\Factory\Driver\CpuIdDriver;
use Boson\Component\CpuInfo\Factory\Driver\EnvDriver;
use Boson\Component\CpuInfo\Factory\Driver\LinuxProcCpuInfoDriver;
use Boson\Component\CpuInfo\Factory\Driver\SysctlDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsProcessorFeaturesDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistryDriver;
use Boson\Component\CpuInfo\Factory\Driver\WindowsSysInfoDriver;

/**
 * Creates the information about the CPU of the current machine.
 */
final readonly class DefaultCentralProcessorFactory implements CentralProcessorFactoryInterface
{
    private CentralProcessorFactoryInterface $factory;

    public function __construct(
        ArchitectureFactoryInterface $architectureFactory = new DefaultArchitectureFactory(),
    ) {
        $this->factory = new CentralProcessorFactory(
            architectureFactory: $architectureFactory,
            drivers: [
                EnvDriver::createForOverrideEnvVariables(),
                new LinuxProcCpuInfoDriver(),
                new WindowsRegistryDriver(),
                new WindowsSysInfoDriver(),
                new WindowsProcessorFeaturesDriver(),
                new SysctlDriver(),
                new CpuIdDriver(),
                // The Windows variable contains the number of the logical
                // processors (threads) of the processor group
                new EnvDriver(threadsEnvVariableNames: ['NUMBER_OF_PROCESSORS']),
            ],
        );
    }

    public function createCentralProcessor(): CentralProcessor
    {
        return $this->factory->createCentralProcessor();
    }
}
