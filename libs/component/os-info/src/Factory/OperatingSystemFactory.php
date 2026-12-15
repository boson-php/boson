<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory;

use Boson\Component\OsInfo\Factory\Driver\CodenameDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\EditionDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\NameDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\VersionDriverInterface;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\OperatingSystem;

/**
 * Creates the information about an operating system using the drivers.
 */
final readonly class OperatingSystemFactory implements OperatingSystemFactoryInterface
{
    /**
     * The name of the operating system whose name is not detected.
     *
     * @var non-empty-string
     */
    public const string DEFAULT_UNKNOWN_NAME = 'unknown';

    /**
     * The drivers in the order of their priority.
     *
     * @var list<object>
     */
    private array $drivers;

    /**
     * @param iterable<mixed, object> $drivers
     */
    public function __construct(
        private FamilyFactoryInterface $familyFactory,
        iterable $drivers = [],
        /**
         * @var non-empty-string
         */
        private string $unknownName = self::DEFAULT_UNKNOWN_NAME,
    ) {
        $this->drivers = \iterator_to_array($drivers, false);
    }

    public function createOperatingSystem(): OperatingSystem
    {
        $family = $this->familyFactory->createFamily();

        return new OperatingSystem(
            family: $family,
            name: $this->getName($family),
            version: $this->getVersion($family),
            codename: $this->getCodename($family),
            edition: $this->getEdition($family),
        );
    }

    /**
     * Returns the first non-null result of the drivers.
     *
     * @template TResult of mixed
     *
     * @param \Closure(object):(TResult|null) $detect
     *
     * @return TResult|null
     */
    private function first(\Closure $detect): mixed
    {
        foreach ($this->drivers as $driver) {
            $result = $detect($driver);

            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    /**
     * @return non-empty-string
     */
    private function getName(FamilyInterface $family): string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof NameDriverInterface
            ? $driver->tryGetName($family)
            : null) ?? $this->unknownName;
    }

    /**
     * @return non-empty-string|null
     */
    private function getVersion(FamilyInterface $family): ?string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof VersionDriverInterface
            ? $driver->tryGetVersion($family)
            : null);
    }

    /**
     * @return non-empty-string|null
     */
    private function getEdition(FamilyInterface $family): ?string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof EditionDriverInterface
            ? $driver->tryGetEdition($family)
            : null);
    }

    /**
     * @return non-empty-string|null
     */
    private function getCodename(FamilyInterface $family): ?string
    {
        return $this->first(static fn(object $driver): ?string => $driver instanceof CodenameDriverInterface
            ? $driver->tryGetCodename($family)
            : null);
    }
}
