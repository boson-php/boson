<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\ContextLoaderFactory;

use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Loads services of the context from YAML files.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ContextYamlFileLoader extends YamlFileLoader
{
    /**
     * The section that is being loaded.
     *
     * @var array<array-key, mixed>
     */
    private array $content = [];

    public function __construct(
        ContainerBuilder $container,
        FileLocatorInterface $locator,
        private readonly ContextSlicer $slicer,
        ?string $environment = null,
    ) {
        parent::__construct($container, $locator, $environment);
    }

    public function load(mixed $resource, ?string $type = null): mixed
    {
        // Only strings are supported by the loader
        // @phpstan-ignore argument.type
        $path = $this->locator->locate($resource);

        // The file must be tracked even if there is nothing to load from it
        $this->container->fileExists($path);

        foreach ($this->slicer->slice($this->parseFile($path), $path) as $position => $section) {
            $this->loadSection($section, SectionPath::create($path, $position));
        }

        return null;
    }

    public function loadSection(ConfigSection $section, string $path): void
    {
        $this->content = $section->content;

        if ($section->context === null) {
            parent::load($path);

            return;
        }

        $this->slicer->executeInContext(function () use ($path): void {
            parent::load($path);
        });
    }

    public function setCurrentDir(string $dir): void
    {
        parent::setCurrentDir(SectionPath::normalizeDirectory($dir));
    }

    /**
     * Replaces the content of the file, because Symfony has
     * no other way to load services from an array.
     *
     * @return array<array-key, mixed>
     */
    protected function loadFile(string $file): array
    {
        return $this->content;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function parseFile(string $path): array
    {
        $prepend = $this->prepend;

        // Symfony does not reject unknown sections in this mode
        $this->prepend = true;

        try {
            return parent::loadFile($path) ?? [];
        } finally {
            $this->prepend = $prepend;
        }
    }
}
