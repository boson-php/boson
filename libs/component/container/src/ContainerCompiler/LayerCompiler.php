<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerCompiler\CompileDescendantsPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportAncestorsPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportedServicesGuardPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\ImportParametersPass;
use Boson\Component\Container\ContainerCompiler\LayerCompiler\RestoreAutoconfigurationPass;
use Boson\Component\Container\Exception\ContainerException;
use Boson\Component\Container\Exception\UnavailableServiceException;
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
     * The priority with which Symfony applies the autoconfiguration.
     */
    private const int AUTOCONFIGURATION_PRIORITY = 100;

    /**
     * @throws ContainerException in case of the layers contradict each other
     */
    public function compile(Layer $layer): void
    {
        $this->registerCompilerPasses($layer);

        try {
            $layer->container->compile();
        } catch (ServiceNotFoundException $e) {
            throw $this->createServiceException($layer, $e);
        }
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

        // The autoconfiguration of the layer should
        // not affect the services of ancestors
        $container->addCompilerPass(
            pass: new RestoreAutoconfigurationPass(),
            type: PassConfig::TYPE_BEFORE_OPTIMIZATION,
            priority: self::AUTOCONFIGURATION_PRIORITY - 1,
        );

        // The nested layers may need services that this one does not use
        $container->addCompilerPass(
            pass: new CompileDescendantsPass($layer, $this),
            type: PassConfig::TYPE_BEFORE_REMOVING,
            priority: \PHP_INT_MIN,
        );

        // No compiler pass of the user should bypass the check
        $container->addCompilerPass(
            pass: new ImportedServicesGuardPass($layer),
            type: PassConfig::TYPE_AFTER_REMOVING,
            priority: \PHP_INT_MIN,
        );
    }

    /**
     * Returns the exception that names the owner of the
     * missing service, or the given one if there is no owner.
     */
    private function createServiceException(
        Layer $layer,
        ServiceNotFoundException $e,
    ): UnavailableServiceException|ServiceNotFoundException {
        // The exception may come from a nested layer that has already handled it
        if (!$layer->container->hasDefinition($e->getSourceId() ?? '')) {
            return $e;
        }

        $owner = $layer->findUnrelatedOwner($e->getId());

        if ($owner === null) {
            return $e;
        }

        return UnavailableServiceException::becauseServiceBelongsToLayer(
            id: $e->getId(),
            layer: $layer->name,
            owner: $owner->name,
            previous: $e,
        );
    }
}
