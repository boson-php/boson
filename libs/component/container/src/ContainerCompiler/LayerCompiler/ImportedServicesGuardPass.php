<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Boson\Component\Container\Exception\ImportedServiceModifiedException;
use Symfony\Component\DependencyInjection\Compiler\AbstractRecursivePass;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Prevents the layer from changing services of its ancestors.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ImportedServicesGuardPass extends AbstractRecursivePass
{
    protected bool $skipScalars = true;

    public function __construct(
        private readonly Layer $layer,
    ) {}

    protected function processValue(mixed $value, bool $isRoot = false): mixed
    {
        if ($value instanceof ImportedDefinition) {
            $this->serviceIsNotModifiedOrFail($value);

            return $value;
        }

        if ($value instanceof Definition) {
            $this->serviceIsNotInheritedOrFail($value);
        }

        return parent::processValue($value, $isRoot);
    }

    private function serviceIsNotModifiedOrFail(ImportedDefinition $definition): void
    {
        if (!$definition->isModified) {
            return;
        }

        throw ImportedServiceModifiedException::becauseServiceBelongsToAncestor(
            id: $definition->service,
            context: $this->layer->name,
            ancestor: $definition->owner,
        );
    }

    /**
     * A service that inherits an imported one does not create a new object,
     * but receives and changes the object of the ancestor.
     */
    private function serviceIsNotInheritedOrFail(Definition $definition): void
    {
        $factory = $definition->getFactory();

        if (!\is_array($factory) || !$factory[0] instanceof Reference) {
            return;
        }

        $owner = $this->layer->findAncestorById((string) $factory[0]);

        if ($owner === null) {
            return;
        }

        throw ImportedServiceModifiedException::becauseServiceIsInherited(
            // The identifier is always known while the definition is being processed
            // @phpstan-ignore argument.type
            id: $this->currentId,
            context: $this->layer->name,
            ancestor: $owner->name,
        );
    }
}
