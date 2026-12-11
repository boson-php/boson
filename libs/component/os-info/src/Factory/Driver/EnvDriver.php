<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory\Driver;

use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\Standard;
use Boson\Component\OsInfo\StandardInterface;

final readonly class EnvDriver implements
    NameDriverInterface,
    VersionDriverInterface,
    CodenameDriverInterface,
    EditionDriverInterface,
    StandardsDriverInterface
{
    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_NAME = 'BOSON_OS_NAME';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_VERSION = 'BOSON_OS_VERSION';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_CODENAME = 'BOSON_OS_CODENAME';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_EDITION = 'BOSON_OS_EDITION';

    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_STANDARDS = 'BOSON_OS_STANDARDS';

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
        /**
         * @var list<non-empty-string>
         */
        private array $standardsEnvVariableNames = [],
    ) {}

    /**
     * Creates an instance configured to use the default override
     * environment variable.
     */
    public static function createForOverrideEnvVariables(): self
    {
        return new self(
            nameEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_NAME],
            versionEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_VERSION],
            codenameEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_CODENAME],
            editionEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_EDITION],
            standardsEnvVariableNames: [self::DEFAULT_OVERRIDE_ENV_STANDARDS],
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
     * The list is separated by the ";" (like the Windows "PATH")
     * or the ":" (like the *nix "PATH"), a standard unknown to the
     * library is a valid standard of the system.
     *
     * @return non-empty-list<StandardInterface>|null
     */
    public function tryGetStandards(FamilyInterface $family): ?array
    {
        $value = $this->tryGetEnvironmentAsString($this->standardsEnvVariableNames);

        if ($value === null) {
            return null;
        }

        $standards = [];

        foreach (\explode(';', \str_replace(':', ';', $value)) as $name) {
            $name = \trim($name);

            if ($name !== '') {
                $standards[] = Standard::tryFrom($name) ?? new Standard($name);
            }
        }

        if ($standards === []) {
            return null;
        }

        return $standards;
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
