<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry\Advapi32Registry;
use Boson\Component\CpuInfo\Factory\Driver\WindowsRegistry\RegistryInterface;

/**
 * Reads the CPU vendor and name from the Windows registry.
 */
final readonly class WindowsRegistryDriver implements
    VendorDriverInterface,
    NameDriverInterface
{
    /**
     * @var non-empty-string
     */
    private const string REG_PATH_CPU_INFO = 'HARDWARE\DESCRIPTION\System\CentralProcessor\0';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_VENDOR = 'VendorIdentifier';

    /**
     * @var non-empty-string
     */
    private const string REG_KEY_NAME = 'ProcessorNameString';

    public function __construct(
        /**
         * @internal the source of the values is replaceable for the testing purposes only
         */
        private RegistryInterface $registry = new Advapi32Registry(self::REG_PATH_CPU_INFO),
    ) {}

    public function tryGetVendor(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString(self::REG_KEY_VENDOR);
    }

    public function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetString(self::REG_KEY_NAME);
    }

    /**
     * @param non-empty-string $name
     *
     * @return non-empty-string|null
     */
    private function tryGetString(string $name): ?string
    {
        // Some Intel CPUs pad the name with the leading spaces
        $value = \trim($this->registry->readString($name), ' ');

        if ($value === '') {
            return null;
        }

        return $value;
    }
}
