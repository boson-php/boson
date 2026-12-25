<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Boson\Component\Container\ContainerCompiler\Layer;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Makes parameters of all ancestors available in the layer, including
 * those that have been added during the compilation.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ImportParametersPass implements CompilerPassInterface
{
    public function __construct(
        private Layer $layer,
    ) {}

    public function process(ContainerBuilder $container): void
    {
        foreach ($this->layer->ancestors as $ancestor) {
            $this->importParameters($container, $ancestor->container);
        }
    }

    private function importParameters(ContainerBuilder $container, ContainerBuilder $ancestor): void
    {
        $parameters = $ancestor->getParameterBag();

        foreach ($parameters->all() as $name => $value) {
            if ($container->hasParameter($name)) {
                continue;
            }

            // The value has already been resolved by the ancestor, so it has
            // to be converted back to the form in which it can be resolved again
            $value = $ancestor->resolveEnvPlaceholders($parameters->escapeValue($value));

            // The conversion keeps the type of the parameter,
            // but Symfony declares its result as "mixed"
            // @phpstan-ignore argument.type
            $container->setParameter($name, $value);
        }
    }
}
