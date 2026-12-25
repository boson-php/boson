<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerFileLoaderFactory;
use Boson\Component\Container\Exception\ContainerException;

/**
 * Fills all layers with the services from configuration files.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerLoader
{
    public function __construct(
        private LayerFileLoaderFactory $loaders = new LayerFileLoaderFactory(),
    ) {}

    /**
     * @param non-empty-list<non-empty-string> $files
     *
     * @throws ContainerException in case of the files use layers incorrectly
     */
    public function load(LayerDeclaration $declaration, array $files): Layer
    {
        $root = new Layer($declaration);

        foreach ($root->tree as $layer) {
            $this->loadLayer($layer, $declaration->names, $files);
        }

        return $root;
    }

    /**
     * @param non-empty-list<non-empty-string> $names the names of all layers
     * @param non-empty-list<non-empty-string> $files
     */
    private function loadLayer(Layer $layer, array $names, array $files): void
    {
        $this->prepareContainer($layer);

        $loader = $this->loaders->createLoader($names, $layer->name, $layer->container);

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

        if ($layer->declaration->configure !== null) {
            ($layer->declaration->configure)($container);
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
