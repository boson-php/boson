<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\ContextLoaderFactory;

use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\DependencyInjection\Attribute\WhenNot;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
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
        $this->container->fileExists($path);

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

    private function execute(string $path): mixed
    {
        // Declares the "env()", "param()" and other functions used by the files
        \class_exists(ContainerConfigurator::class);

        if (!\class_exists(App::class)) {
            // Symfony declares this class in the same way
            // @phpstan-ignore class.notFound
            \class_alias(AppReference::class, App::class);
        }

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
            $this->loadFunction(new \ReflectionFunction($config(...)), $path);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private function loadSections(array $config, string $path): void
    {
        foreach ($this->slicer->slice($config, $path) as $section) {
            $content = [];

            foreach ($section->content as $key => $value) {
                $content[$key] = ContainerConfigurator::processValue($value, $key === 'services');
            }

            $this->sections->loadSection(new ConfigSection($content, $section->context), $path);
        }
    }

    private function loadFunction(\ReflectionFunction $function, string $path): void
    {
        if (!$this->isEnabled($function)) {
            return;
        }

        // The function that knows nothing about contexts describes the root one
        if ($this->slicer->isCommon && !$this->slicer->isRoot && !$this->isContextAware($function)) {
            return;
        }

        $configurator = new ContainerConfigurator(
            container: $this->container,
            loader: $this,
            instanceof: $this->instanceof,
            path: SectionPath::create($path, $this->slicer->position),
            file: $path,
            env: $this->env,
        );

        $arguments = \array_map(
            fn(\ReflectionParameter $parameter): mixed => $this->getArgument($parameter, $configurator, $path),
            $function->getParameters(),
        );

        $this->slicer->executeInContext(static function () use ($function, $arguments): void {
            $function->invokeArgs($arguments);
        });
    }

    private function isEnabled(\ReflectionFunction $function): bool
    {
        $when = $function->getAttributes(When::class, \ReflectionAttribute::IS_INSTANCEOF);
        $whenNot = $function->getAttributes(WhenNot::class, \ReflectionAttribute::IS_INSTANCEOF);

        if ($when !== [] && $whenNot !== []) {
            throw new LogicException('Using both #[When] and #[WhenNot] attributes on the same target is not allowed');
        }

        $isCurrent = fn(\ReflectionAttribute $attribute): bool => $attribute->newInstance()->env === $this->env;

        if ($when !== []) {
            return \array_any($when, $isCurrent);
        }

        return !\array_any($whenNot, $isCurrent);
    }

    private function isContextAware(\ReflectionFunction $function): bool
    {
        return \array_any(
            $function->getParameters(),
            fn(\ReflectionParameter $parameter): bool => $this->getSignature($parameter) === 'string $context',
        );
    }

    private function getArgument(
        \ReflectionParameter $parameter,
        ContainerConfigurator $configurator,
        string $path,
    ): mixed {
        $signature = $this->getSignature($parameter);
        $type = \strstr($signature, ' $', true);

        return match (true) {
            $type === ContainerConfigurator::class => $configurator,
            $type === ContainerBuilder::class => $this->container,
            $type === FileLoader::class,
            $type === PhpFileLoader::class => $this,
            $signature === 'string $context' => $this->slicer->context,
            $signature === 'string $env' && $this->env !== null => $this->env,
            default => throw new InvalidArgumentException(\sprintf(
                'Could not resolve argument "%s" for "%s"',
                $signature,
                $path,
            )),
        };
    }

    /**
     * Returns the type and the name of the parameter, like "string $context".
     */
    private function getSignature(\ReflectionParameter $parameter): string
    {
        return \ltrim($parameter->getType() . ' $' . $parameter->name, '? ');
    }
}
