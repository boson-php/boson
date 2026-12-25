<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerLoader\ContextLoaderFactory;
use Boson\Component\Container\Context;
use Boson\Component\Container\Exception\ContainerException;

/**
 * Fills the layers of all contexts with the services from configuration files.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerLoader
{
    public function __construct(
        private ContextLoaderFactory $loaders = new ContextLoaderFactory(),
    ) {}

    /**
     * @param non-empty-list<non-empty-string> $files
     *
     * @throws ContainerException in case of the files use contexts incorrectly
     */
    public function load(Context $context, array $files): Layer
    {
        $root = new Layer($context);

        foreach ($root->tree as $layer) {
            $this->loadLayer($layer, $context, $files);
        }

        return $root;
    }

    /**
     * @param non-empty-list<non-empty-string> $files
     */
    private function loadLayer(Layer $layer, Context $context, array $files): void
    {
        $this->prepareContainer($layer);

        $loader = $this->loaders->createLoader($context, $layer->name, $layer->container);

        foreach ($files as $file) {
            $loader->load($file);
        }
    }

    /**
     * Sets up everything that must be available before the files are loaded.
     */
    private function prepareContainer(Layer $layer): void
    {
        $container = $layer->container;

        // The files are not monitored for changes: the caller
        // decides when the containers have to be rebuilt
        $container->setResourceTracking(false);

        $this->importParameters($layer);

        if ($layer->context->configure !== null) {
            ($layer->context->configure)($container);
        }
    }

    private function importParameters(Layer $layer): void
    {
        if ($layer->parent === null) {
            return;
        }

        $layer->container->getParameterBag()
            ->add($layer->parent->container->getParameterBag()->all());
    }
}
