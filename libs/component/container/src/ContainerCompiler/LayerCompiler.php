<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\Exception\ContainerException;
use Boson\Component\Container\Exception\DependencyOnDescendantException;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 * Compiles the layer and all layers nested in it.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerCompiler
{
    /**
     * @throws ContainerException in case of the layers contradict each other
     */
    public function compile(Layer $layer): void
    {
        $container = $layer->container;

        foreach ($layer->context->services as $service) {
            $container->register($service, $service)
                ->setSynthetic(true)
                ->setPublic(true);
        }

        $container->addCompilerPass(
            pass: new ImportAncestorsPass($layer),
            type: PassConfig::TYPE_BEFORE_OPTIMIZATION,
            priority: \PHP_INT_MAX,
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

        try {
            $container->compile();
        } catch (ServiceNotFoundException $e) {
            throw $this->findDescendantDependency($layer, $e) ?? $e;
        }
    }

    private function findDescendantDependency(
        Layer $layer,
        ServiceNotFoundException $e,
    ): ?DependencyOnDescendantException {
        $service = $e->getSourceId();

        // The error may come from a nested layer
        if ($service === null || !$layer->container->hasDefinition($service)) {
            return null;
        }

        $descendant = $layer->findDescendantByService($e->getId());

        if ($descendant === null) {
            return null;
        }

        return DependencyOnDescendantException::becauseServiceIsDefinedInDescendant(
            service: $service,
            context: $layer->context->name,
            dependency: $e->getId(),
            descendant: $descendant->context->name,
            previous: $e,
        );
    }
}
