<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

/**
 * Creates the family from the environment variables.
 */
final readonly class EnvFamilyFactory implements FamilyFactoryInterface
{
    /**
     * The name of the environment variable which overrides the family.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_FAMILY = 'BOSON_OS_FAMILY';

    public function __construct(
        /**
         * The factory used in case of the family is not overridden.
         */
        private FamilyFactoryInterface $delegate,
        /**
         * The names of the environment variables to read.
         *
         * @var list<non-empty-string>
         */
        private array $envVariableNames = [],
    ) {}

    /**
     * Creates the factory which reads the default override variable.
     */
    public static function createForOverrideEnvVariables(FamilyFactoryInterface $delegate): self
    {
        return new self($delegate, [
            self::DEFAULT_OVERRIDE_ENV_FAMILY,
        ]);
    }

    /**
     * @return non-empty-string|null
     */
    private function tryGetFamilyFromEnvironmentAsString(): ?string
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

    public function createFamily(): FamilyInterface
    {
        $name = $this->tryGetFamilyFromEnvironmentAsString();

        if ($name === null) {
            return $this->delegate->createFamily();
        }

        // A family unknown to the library (like "Haiku")
        // is a valid family of the system
        return Family::of($name);
    }
}
