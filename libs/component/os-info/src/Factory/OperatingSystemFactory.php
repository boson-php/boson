<?php

declare(strict_types=1);

namespace Boson\Component\OsInfo\Factory;

use Boson\Component\OsInfo\Factory\Driver\CodenameDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\EditionDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\NameDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\StandardsDriverInterface;
use Boson\Component\OsInfo\Factory\Driver\VersionDriverInterface;
use Boson\Component\OsInfo\Family\Factory\FamilyFactoryInterface;
use Boson\Component\OsInfo\FamilyInterface;
use Boson\Component\OsInfo\OperatingSystem;
use Boson\Component\OsInfo\StandardInterface;

final readonly class OperatingSystemFactory implements OperatingSystemFactoryInterface
{
    /**
     * @var non-empty-string
     */
    public const string DEFAULT_UNKNOWN_NAME = 'unknown';

    /**
     * @var list<object>
     */
    private array $drivers;

    /**
     * @param iterable<mixed, object> $drivers
     * @param non-empty-string $unknownName
     */
    public function __construct(
        private FamilyFactoryInterface $familyFactory,
        iterable $drivers = [],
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
            standards: $this->getStandards($family),
        );
    }

    /**
     * Returns the first non-null result of the drivers in the order
     * of their priority, a driver of another kind returns {@see null}.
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

    /**
     * @return iterable<array-key, StandardInterface>
     */
    private function getStandards(FamilyInterface $family): iterable
    {
        return $this->first(static fn(object $driver): ?iterable => $driver instanceof StandardsDriverInterface
            ? $driver->tryGetStandards($family)
            : null) ?? [];
    }
}
