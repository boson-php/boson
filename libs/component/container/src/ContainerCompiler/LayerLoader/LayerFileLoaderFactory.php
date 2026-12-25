<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\Config\Loader\DelegatingLoader;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Loader\LoaderResolver;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\DirectoryLoader;

/**
 * Creates loaders of configuration files for each layer of the tree.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerFileLoaderFactory
{
    public function __construct(
        private ?string $environment = null,
        private FileLocatorInterface $locator = new FileLocator(),
        /**
         * The beginning of the section name, followed by the name of the layer.
         *
         * @var non-empty-string
         */
        private string $layerPrefix = ConfigSectionParser::LAYER_PREFIX,
    ) {}

    /**
     * @param non-empty-list<non-empty-string> $layers the names of all
     *        layers, starting from the root one
     * @param non-empty-string $layer the name of the layer to load
     */
    public function createLoader(array $layers, string $layer, ContainerBuilder $container): LoaderInterface
    {
        $slicer = new LayerSlicer(
            layer: $layer,
            parser: new ConfigSectionParser($layers, $this->environment, $this->layerPrefix),
        );

        $yaml = new LayerYamlFileLoader(
            container: $container,
            locator: $this->locator,
            slicer: $slicer,
            environment: $this->environment,
        );

        $php = new LayerPhpFileLoader(
            container: $container,
            locator: $this->locator,
            slicer: $slicer,
            yaml: $yaml,
            environment: $this->environment,
        );

        return new DelegatingLoader(new LoaderResolver([
            $yaml,
            $php,
            new DirectoryLoader($container, $this->locator, $this->environment),
        ]));
    }
}
