<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\Exception\ImportedServiceModifiedException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Prevents the layer from changing services of its ancestors.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ImportedServicesGuardPass implements CompilerPassInterface
{
    public function __construct(
        private Layer $layer,
    ) {}

    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if ($definition instanceof ImportedDefinition) {
                $this->serviceIsNotModifiedOrFail($definition);

                continue;
            }

            $this->serviceIsNotInheritedOrFail($id, $definition);
        }
    }

    private function serviceIsNotModifiedOrFail(ImportedDefinition $definition): void
    {
        if (!$definition->isModified) {
            return;
        }

        throw ImportedServiceModifiedException::becauseServiceBelongsToAncestor(
            id: $definition->service,
            context: $this->layer->context->name,
            ancestor: $definition->owner,
        );
    }

    /**
     * A service that inherits an imported one does not create a new object,
     * but receives and changes the object of the ancestor.
     */
    private function serviceIsNotInheritedOrFail(int|string $id, Definition $definition): void
    {
        $factory = $definition->getFactory();

        if (!\is_array($factory) || !$factory[0] instanceof Reference) {
            return;
        }

        $container = (string) $factory[0];
        $owner = \array_find(
            $this->layer->ancestors,
            static fn(Layer $ancestor): bool => $ancestor->id === $container,
        );

        if ($owner === null) {
            return;
        }

        throw ImportedServiceModifiedException::becauseServiceIsInherited(
            // PHP converts numeric keys of an array to integers
            id: (string) $id,
            context: $this->layer->context->name,
            ancestor: $owner->context->name,
        );
    }
}
