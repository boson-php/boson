<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\Exception\ServiceConflictException;
use Boson\Component\Container\LayeredContainer\GeneratedContainer;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Makes services of all ancestors visible in the layer.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ImportAncestorsPass implements CompilerPassInterface
{
    /**
     * The identifiers of services that every container has its own.
     *
     * @var list<non-empty-string>
     */
    private const array NOT_IMPORTED_SERVICES = [GeneratedContainer::SELF_ID];

    /**
     * The prefixes of identifiers of services that every container has its own.
     *
     * @var list<non-empty-string>
     */
    private const array NOT_IMPORTED_PREFIXES = ['.service_locator.'];

    /**
     * The tag that marks classes excluded by the configuration.
     */
    private const string EXCLUDED_TAG = 'container.excluded';

    public function __construct(
        private Layer $layer,
    ) {}

    public function process(ContainerBuilder $container): void
    {
        $own = $this->getDeclaredServices($container);

        foreach ($this->layer->ancestors as $ancestor) {
            $this->importContainer($container, $ancestor);
            $this->importDefinitions($container, $ancestor, $own);
            $this->importAliases($container, $ancestor);
        }
    }

    private function importContainer(ContainerBuilder $container, Layer $ancestor): void
    {
        $container->register($ancestor->id, ContainerInterface::class)
            ->setSynthetic(true);
    }

    /**
     * Returns the services declared by the container itself.
     *
     * @return array<string, Alias|Definition>
     */
    private function getDeclaredServices(ContainerBuilder $container): array
    {
        $services = $container->getAliases();

        foreach ($container->getDefinitions() as $id => $definition) {
            if (!$this->isExcluded($definition)) {
                $services[$id] = $definition;
            }
        }

        return $services;
    }

    /**
     * @param array<string, Alias|Definition> $own the services declared by the layer itself
     */
    private function importDefinitions(ContainerBuilder $container, Layer $ancestor, array $own): void
    {
        foreach ($ancestor->container->getDefinitions() as $id => $definition) {
            if (!$this->isImportable($id, $definition)) {
                continue;
            }

            if (isset($own[$id])) {
                throw ServiceConflictException::becauseServiceIsAlreadyDefined(
                    id: $id,
                    layer: $this->layer->name,
                    ancestor: $ancestor->name,
                );
            }

            // The nearest ancestor wins, for example
            // in case of it decorates the service
            if ($this->isDeclared($container, $id)) {
                continue;
            }

            $container->setDefinition($id, new ImportedDefinition(
                service: $id,
                owner: $ancestor->name,
                container: $ancestor->id,
                origin: $definition,
            ));
        }
    }

    private function importAliases(ContainerBuilder $container, Layer $ancestor): void
    {
        foreach ($ancestor->container->getAliases() as $id => $alias) {
            // The service may be not importable, for example the abstract one
            if ($this->isDeclared($container, $id) || !$container->has((string) $alias)) {
                continue;
            }

            $container->setAlias($id, clone $alias);
        }
    }

    private function isImportable(string $id, Definition $definition): bool
    {
        // The services of farther ancestors are
        // imported directly from their owners
        return !$definition instanceof ImportedDefinition
            && !$definition->isAbstract()
            && !$this->isOwnedByEveryContainer($id);
    }

    private function isOwnedByEveryContainer(string $id): bool
    {
        foreach (self::NOT_IMPORTED_PREFIXES as $prefix) {
            if (\str_starts_with($id, $prefix)) {
                return true;
            }
        }

        return \in_array($id, self::NOT_IMPORTED_SERVICES, true);
    }

    private function isDeclared(ContainerBuilder $container, string $id): bool
    {
        return $container->hasAlias($id)
            || ($container->hasDefinition($id) && !$this->isExcluded($container->getDefinition($id)));
    }

    private function isExcluded(Definition $definition): bool
    {
        // Symfony registers a stub instead of the excluded
        // class, although there is no such service
        return $definition->hasTag(self::EXCLUDED_TAG);
    }
}
