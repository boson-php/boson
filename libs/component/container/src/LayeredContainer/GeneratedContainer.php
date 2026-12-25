<?php

declare(strict_types=1);

namespace Boson\Component\Container\LayeredContainer;

use Boson\Component\Container\LayeredContainer;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

/**
 * The base class of all generated containers.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
abstract class GeneratedContainer extends Container
{
    /**
     * The identifier under which every container is available inside itself.
     */
    public const string SELF_ID = 'service_container';

    // Symfony generates the methods below only for containers that have
    // parameters, and the inherited ones fail with an error in all others

    /**
     * @return array<array-key, mixed>|bool|string|int|float|\UnitEnum|null
     */
    public function getParameter(string $name): array|bool|string|int|float|\UnitEnum|null
    {
        return new FrozenParameterBag()->get($name);
    }

    public function hasParameter(string $name): bool
    {
        return false;
    }

    /**
     * @param array<array-key, mixed>|bool|string|int|float|\UnitEnum|null $value
     */
    public function setParameter(string $name, array|bool|string|int|float|\UnitEnum|null $value): void
    {
        new FrozenParameterBag()->set($name, $value);
    }

    /**
     * Forgets all services without changing their state.
     */
    public function clear(): void
    {
        // Symfony resets every service it still knows about, while
        // external objects and services of ancestors are used by someone else
        $this->privates = [];
        // The destructors of services may still use services of ancestors
        $this->services = $this->getContainers();

        $this->reset();
    }

    /**
     * @return array<array-key, LayeredContainer>
     */
    private function getContainers(): array
    {
        $containers = [];

        foreach ($this->services as $id => $service) {
            if ($service instanceof LayeredContainer) {
                $containers[$id] = $service;
            }
        }

        return $containers;
    }
}
