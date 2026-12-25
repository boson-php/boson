<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Makes attributes of imported services available to the layer.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class RestoreAutoconfigurationPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            if ($definition instanceof ImportedDefinition) {
                $definition->setAutoconfigured($definition->isAutoconfiguredByOwner);
            }
        }
    }
}
