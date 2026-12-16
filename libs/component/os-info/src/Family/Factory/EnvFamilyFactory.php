<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Family\Factory;

use Boson\Component\OsInfo\Family;
use Boson\Component\OsInfo\FamilyInterface;

final readonly class EnvFamilyFactory implements FamilyFactoryInterface
{
    /**
     * @var non-empty-string
     */
    public const string DEFAULT_OVERRIDE_ENV_FAMILY = 'BOSON_OS_FAMILY';

    public function __construct(
        private FamilyFactoryInterface $delegate,
        /**
         * @var list<non-empty-string>
         */
        private array $envVariableNames = [],
    ) {}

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
