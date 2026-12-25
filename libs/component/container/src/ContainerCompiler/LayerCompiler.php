<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\CompileDescendantsPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportAncestorsPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportedServicesGuardPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportParametersPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\RestoreAutoconfigurationPass;
use Boson\Component\Container\Exception\ContainerException;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;

/**
 * Compiles the layer and all layers nested in it.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerCompiler
{
    /**
     * The priority with which Symfony applies the autoconfiguration.
     */
    private const int AUTOCONFIGURATION_PRIORITY = 100;

    /**
     * @throws ContainerException in case of the layers contradict each other
     */
    public function compile(Layer $layer): void
    {
        $this->registerExternalServices($layer);
        $this->registerCompilerPasses($layer);

        $layer->container->compile();
    }

    private function registerCompilerPasses(Layer $layer): void
    {
        $container = $layer->container;

        $container->addCompilerPass(
            pass: new ImportParametersPass($layer),
            type: PassConfig::TYPE_BEFORE_OPTIMIZATION,
            priority: \PHP_INT_MAX,
        );

        $container->addCompilerPass(
            pass: new ImportAncestorsPass($layer),
            type: PassConfig::TYPE_BEFORE_OPTIMIZATION,
            priority: \PHP_INT_MAX,
        );

        // The autoconfiguration of the layer should not affect the services
        // of ancestors, so it has to be applied before
        $container->addCompilerPass(
            pass: new RestoreAutoconfigurationPass(),
            type: PassConfig::TYPE_BEFORE_OPTIMIZATION,
            priority: self::AUTOCONFIGURATION_PRIORITY - 1,
        );

        $container->addCompilerPass(
            pass: new ImportedServicesGuardPass($layer),
            type: PassConfig::TYPE_BEFORE_REMOVING,
            priority: \PHP_INT_MIN + 1,
        );

        // Nothing should change the layer after its services
        // have been imported by the nested ones
        $container->addCompilerPass(
            pass: new CompileDescendantsPass($layer, $this),
            type: PassConfig::TYPE_BEFORE_REMOVING,
            priority: \PHP_INT_MIN,
        );
    }

    private function registerExternalServices(Layer $layer): void
    {
        foreach ($layer->context->services as $service) {
            $layer->container->register($service, $service)
                ->setSynthetic(true)
                ->setPublic(true);
        }
    }
}
