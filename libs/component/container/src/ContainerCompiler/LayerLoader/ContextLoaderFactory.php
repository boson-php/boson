<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Boson\Component\Container\Context;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\Config\Loader\DelegatingLoader;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Loader\LoaderResolver;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\DirectoryLoader;
use Symfony\Component\DependencyInjection\Loader\GlobFileLoader;

/**
 * Creates loaders of configuration files for each context of the tree.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ContextLoaderFactory
{
    public function __construct(
        private ?string $environment = null,
        private FileLocatorInterface $locator = new FileLocator(),
        /**
         * The beginning of the section name, followed by the name of the context.
         *
         * @var non-empty-string
         */
        private string $contextPrefix = ConfigSectionParser::CONTEXT_PREFIX,
    ) {}

    /**
     * @param Context $root the whole tree of contexts
     * @param non-empty-string $context the name of the context to load
     */
    public function createLoader(Context $root, string $context, ContainerBuilder $container): LoaderInterface
    {
        $slicer = new ContextSlicer(
            context: $context,
            parser: new ConfigSectionParser($root->names, $this->environment, $this->contextPrefix),
        );

        $yaml = new ContextYamlFileLoader(
            container: $container,
            locator: $this->locator,
            slicer: $slicer,
            environment: $this->environment,
        );

        $php = new ContextPhpFileLoader(
            container: $container,
            locator: $this->locator,
            slicer: $slicer,
            sections: $yaml,
            environment: $this->environment,
        );

        return new DelegatingLoader(new LoaderResolver([
            $yaml,
            $php,
            new GlobFileLoader($container, $this->locator, $this->environment),
            new DirectoryLoader($container, $this->locator, $this->environment),
        ]));
    }
}
