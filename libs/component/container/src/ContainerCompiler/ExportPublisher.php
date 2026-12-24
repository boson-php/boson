<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Symfony\Component\DependencyInjection\Argument\ArgumentInterface;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Makes services of the layer available to its compiled descendants that use them.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ExportPublisher
{
    public function publish(Layer $owner): void
    {
        $this->publishUsedBy($owner, $owner);
    }

    private function publishUsedBy(Layer $owner, Layer $layer): void
    {
        foreach ($layer->children as $child) {
            $this->publishValue($owner, $child->container->getDefinitions());
            $this->publishUsedBy($owner, $child);
        }
    }

    private function publishValue(Layer $owner, mixed $value): void
    {
        if ($value instanceof ArgumentInterface) {
            $value = $value->getValues();
        }

        if (\is_array($value)) {
            foreach ($value as $item) {
                $this->publishValue($owner, $item);
            }

            return;
        }

        if ($value instanceof ImportedDefinition) {
            if ($value->owner === $owner->context->name) {
                $owner->container->getDefinition($value->service)
                    ->setPublic(true);
            }

            return;
        }

        // The compilation inlines definitions into each other,
        // so an imported one may be found at any depth
        if ($value instanceof Definition) {
            $this->publishValue($owner, [
                $value->getArguments(),
                $value->getProperties(),
                $value->getMethodCalls(),
                $value->getFactory(),
                $value->getConfigurator(),
            ]);
        }
    }
}
