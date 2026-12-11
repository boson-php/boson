<?php

declare(strict_types=1);

namespace Boson\Component\CpuInfo\Factory\Driver;

use Boson\Component\CpuInfo\ArchitectureInterface;

final readonly class EnvDriver implements
    NameDriverInterface,
    VendorDriverInterface,
    CoresDriverInterface,
    ThreadsDriverInterface
{
    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_NAME = 'BOSON_CPU_NAME';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_VENDOR = 'BOSON_CPU_VENDOR';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_CORES = 'BOSON_CPU_CORES';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_THREADS = 'BOSON_CPU_THREADS';

    public function __construct(
        /**
         * @var list<non-empty-string>
         */
        private array $nameEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $vendorEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $coresEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $threadsEnvVariableNames = [],
    ) {}

    /**
     * Creates an instance configured to use the default override
     * environment variable.
     */
    public static function createForOverrideEnvVariables(): self
    {
        return new self(
            nameEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_NAME],
            vendorEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_VENDOR],
            coresEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_CORES],
            threadsEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_THREADS],
        );
    }

    public function tryGetName(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetEnvironmentAsString($this->nameEnvVariableNames);
    }

    public function tryGetVendor(ArchitectureInterface $arch): ?string
    {
        return $this->tryGetEnvironmentAsString($this->vendorEnvVariableNames);
    }

    public function tryGetCores(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetEnvironmentAsCount($this->coresEnvVariableNames);
    }

    public function tryGetThreads(ArchitectureInterface $arch): ?int
    {
        return $this->tryGetEnvironmentAsCount($this->threadsEnvVariableNames);
    }

    /**
     * The invalid value (like "auto" or "0") is skipped, so the next
     * variable is read, and without a valid one the next drivers
     * detect the real count.
     *
     * @param iterable<mixed, non-empty-string> $envVariables
     *
     * @return int<1, max>|null
     */
    private function tryGetEnvironmentAsCount(iterable $envVariables): ?int
    {
        foreach ($envVariables as $name) {
            // The "putenv()" at runtime does not change the "$_SERVER"
            $server = $_SERVER[$name] ?? \getenv($name);

            if (!\is_string($server)) {
                continue;
            }

            $count = \filter_var($server, \FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if (\is_int($count)) {
                return $count;
            }
        }

        return null;
    }

    /**
     * @param iterable<mixed, non-empty-string> $envVariables
     *
     * @return non-empty-string|null
     */
    private function tryGetEnvironmentAsString(iterable $envVariables): ?string
    {
        foreach ($envVariables as $name) {
            // The "putenv()" at runtime does not change the "$_SERVER"
            $server = $_SERVER[$name] ?? \getenv($name);

            if (\is_string($server) && $server !== '') {
                return $server;
            }
        }

        return null;
    }
}
