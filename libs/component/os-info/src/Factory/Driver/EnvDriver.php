<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\FamilyInterface;

/**
 * Reads the information from the environment variables.
 */
final readonly class EnvDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    CodenameDriverInterface,
    EditionDriverInterface
{
    /**
     * The name of the environment variable which overrides the name.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_NAME = 'BOSON_OS_NAME';

    /**
     * The name of the environment variable which overrides the version.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_VERSION = 'BOSON_OS_VERSION';

    /**
     * The name of the environment variable which overrides the codename.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_CODENAME = 'BOSON_OS_CODENAME';

    /**
     * The name of the environment variable which overrides the edition.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_EDITION = 'BOSON_OS_EDITION';

    public function __construct(
        /**
         * @var list<non-empty-string>
         */
        private array $nameEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $versionEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $codenameEnvVariableNames = [],
        /**
         * @var list<non-empty-string>
         */
        private array $editionEnvVariableNames = [],
    ) {}

    /**
     * Creates the driver which reads the default override variables.
     */
    public static function createForOverrideEnvVariables(): self
    {
        return new self(
            nameEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_NAME],
            versionEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_VERSION],
            codenameEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_CODENAME],
            editionEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_EDITION],
        );
    }

    public function tryGetName(FamilyInterface $family): ?string
    {
        return $this->tryGetEnvironmentAsString($this->nameEnvVariableNames);
    }

    public function tryGetVersion(FamilyInterface $family): ?string
    {
        return $this->tryGetEnvironmentAsString($this->versionEnvVariableNames);
    }

    public function tryGetCodename(FamilyInterface $family): ?string
    {
        return $this->tryGetEnvironmentAsString($this->codenameEnvVariableNames);
    }

    public function tryGetEdition(FamilyInterface $family): ?string
    {
        return $this->tryGetEnvironmentAsString($this->editionEnvVariableNames);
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
