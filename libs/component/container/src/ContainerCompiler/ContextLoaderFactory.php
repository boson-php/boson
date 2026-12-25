<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\ContainerCompiler\ContextLoaderFactory\ContextPhpFileLoader;
use Boson\Component\Container\ContainerCompiler\ContextLoaderFactory\ContextSlicer;
use Boson\Component\Container\ContainerCompiler\ContextLoaderFactory\ContextYamlFileLoader;
use Boson\Component\Container\Context;
use Symfony\Component\Config\FileLocator;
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
        private Context $root,
        private ?string $environment = null,
    ) {}

    /**
     * @param non-empty-string $context
     */
    public function createLoader(string $context, ContainerBuilder $container): LoaderInterface
    {
        $locator = new FileLocator();
        $slicer = new ContextSlicer($this->root, $context, $this->environment);

        $yaml = new ContextYamlFileLoader(
            container: $container,
            locator: $locator,
            slicer: $slicer,
            environment: $this->environment,
        );

        $php = new ContextPhpFileLoader(
            container: $container,
            locator: $locator,
            slicer: $slicer,
            sections: $yaml,
            environment: $this->environment,
        );

        return new DelegatingLoader(new LoaderResolver([
            $yaml,
            $php,
            new GlobFileLoader($container, $locator, $this->environment),
            new DirectoryLoader($container, $locator, $this->environment),
        ]));
    }
}
