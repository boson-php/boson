<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;
use Symfony\Component\DependencyInjection\Loader\Configurator\AppReference;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\FileLoader;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

/**
 * Loads services of the context from PHP files.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ContextPhpFileLoader extends PhpFileLoader
{
    public function __construct(
        ContainerBuilder $container,
        FileLocatorInterface $locator,
        private readonly ContextSlicer $slicer,
        /**
         * Arrays returned by PHP files have the same format as YAML files.
         */
        private readonly ContextYamlFileLoader $sections,
        ?string $environment = null,
    ) {
        parent::__construct($container, $locator, $environment);
    }

    public function load(mixed $resource, ?string $type = null): mixed
    {
        // Only strings are supported by the loader
        // @phpstan-ignore argument.type
        $path = $this->locator->locate($resource);

        $this->setCurrentDir(\dirname($path));

        // The file may be imported by another one that has its own conditions
        $instanceof = $this->instanceof;
        $this->instanceof = [];

        try {
            $this->loadConfig($this->execute($path), $path);
        } finally {
            $this->instanceof = $instanceof;
            $this->registerAliasesForSinglyImplementedInterfaces();
        }

        return null;
    }

    public function setCurrentDir(string $dir): void
    {
        parent::setCurrentDir(SectionPath::normalizeDirectory($dir));
    }

    /**
     * Makes classes and functions used by the files available.
     */
    private function declareSymbols(): void
    {
        // Declares the "env()", "param()" and other functions
        \class_exists(ContainerConfigurator::class);

        if (!\class_exists(App::class)) {
            // Symfony declares this class in the same way
            // @phpstan-ignore class.notFound
            \class_alias(AppReference::class, App::class);
        }
    }

    private function execute(string $path): mixed
    {
        $this->declareSymbols();

        // The file may use the arguments of this function,
        // but should not have access to the private scope
        $include = \Closure::bind(
            static fn(string $path, ContainerBuilder $container, FileLoader $loader, ?string $env): mixed
                => include $path,
            null,
            null,
        );

        return $include($path, $this->container, $this, $this->env);
    }

    private function loadConfig(mixed $config, string $path): void
    {
        if (\is_array($config)) {
            $this->loadSections($config, $path);
        }

        if (\is_object($config) && \is_callable($config)) {
            $this->loadFunction($config, $path);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private function loadSections(array $config, string $path): void
    {
        foreach ($this->slicer->slice($config, $path) as $section) {
            // Unlike YAML, the array has no anonymous services whose
            // identifiers depend on the path, so it can be the same
            $this->sections->loadSection($this->processSection($section), $path);
        }
    }

    /**
     * Returns the section in which the objects created by the functions
     * of Symfony are replaced by the values that YAML files consist of.
     */
    private function processSection(ConfigSection $section): ConfigSection
    {
        $content = [];

        foreach ($section->content as $key => $value) {
            $content[$key] = ContainerConfigurator::processValue($value, $key === ConfigSection::SERVICES_KEY);
        }

        return new ConfigSection($content, $section->context);
    }

    private function loadFunction(callable $config, string $path): void
    {
        $function = new ConfigFunction($config, $path);

        if (!$function->isEnabled($this->env)) {
            return;
        }

        if (!$function->isContextAware && !$this->slicer->isDefaultContext) {
            return;
        }

        $configurator = new ContainerConfigurator(
            container: $this->container,
            loader: $this,
            instanceof: $this->instanceof,
            path: $this->slicer->createSectionPath($path),
            file: $path,
            env: $this->env,
        );

        $this->slicer->executeInContext(function () use ($function, $configurator): void {
            $function->call([
                ContainerConfigurator::class => $configurator,
                ContainerBuilder::class => $this->container,
                FileLoader::class => $this,
                PhpFileLoader::class => $this,
                ConfigFunction::CONTEXT_PARAMETER => $this->slicer->context,
                ConfigFunction::ENVIRONMENT_PARAMETER => $this->env,
            ]);
        });
    }
}
