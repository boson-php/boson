<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Architecture\Factory;

use Boson\Component\CpuInfo\Architecture;
use Boson\Component\CpuInfo\ArchitectureInterface;

/**
 * Creates the CPU architecture from the environment variables.
 */
final readonly class EnvArchitectureFactory implements ArchitectureFactoryInterface
{
    /**
     * The name of the environment variable which overrides the architecture.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_NAME = 'BOSON_CPU_ARCH';

    public function __construct(
        private ArchitectureFactoryInterface $delegate,
        /**
         * @var list<non-empty-string>
         */
        private array $envVariableNames = [],
    ) {}

    /**
     * Creates the factory which reads the default override variable.
     */
    public static function createForOverrideEnvVariables(ArchitectureFactoryInterface $delegate): self
    {
        return new self($delegate, [
            self::DEFAULT_OVERRIDE_ENV_NAME,
        ]);
    }

    /**
     * @return non-empty-string|null
     */
    private function tryGetNameFromEnvironment(): ?string
    {
        foreach ($this->envVariableNames as $name) {
            // The "putenv()" at runtime does not change the "$_SERVER"
            $server = $_SERVER[$name] ?? \getenv($name);

            if (\is_string($server) && $server !== '') {
                return $server;
            }
        }

        return null;
    }

    public function createArchitecture(): ArchitectureInterface
    {
        $name = $this->tryGetNameFromEnvironment();

        if ($name === null) {
            return $this->delegate->createArchitecture();
        }

        // An architecture unknown to the library (like "s390x")
        // is a valid architecture of the machine
        return Architecture::of($name);
    }
}
