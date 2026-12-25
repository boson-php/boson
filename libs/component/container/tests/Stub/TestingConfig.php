<?php

declare(strict_types=1);

namespace Boson\Component\Container\Tests\Stub;

use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerFileLoaderFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Configuration files loaded into the "root", "window" and "webview" layers.
 */
final readonly class TestingConfig
{
    /**
     * @var non-empty-list<non-empty-string>
     */
    public const array LAYERS = ['root', 'window', 'webview'];

    /**
     * @var non-empty-string
     */
    public string $directory;

    /**
     * @param non-empty-array<non-empty-string, string> $files the content
     *        of the files, the first one is the entry point
     */
    public function __construct(
        private array $files,
    ) {
        $this->directory = \sys_get_temp_dir() . '/boson-container-' . \bin2hex(\random_bytes(8));

        foreach ($files as $name => $content) {
            $pathname = $this->directory . '/' . $name;

            if (!\is_dir(\dirname($pathname))) {
                \mkdir(\dirname($pathname), recursive: true);
            }

            \file_put_contents($pathname, $content);
        }
    }

    /**
     * @return non-empty-array<non-empty-string, ContainerBuilder>
     */
    public function load(?string $environment = null): array
    {
        $factory = new LayerFileLoaderFactory($environment);
        $containers = [];

        foreach (self::LAYERS as $name) {
            $containers[$name] = new ContainerBuilder();

            $factory->createLoader(self::LAYERS, $name, $containers[$name])
                ->load($this->directory . '/' . \array_key_first($this->files));
        }

        return $containers;
    }

    /**
     * Returns identifiers of all services except the container itself.
     *
     * @return list<string>
     */
    public static function getServiceIds(ContainerBuilder $container): array
    {
        return \array_values(\array_diff($container->getServiceIds(), ['service_container']));
    }

    public function __destruct()
    {
        $files = new \RecursiveIteratorIterator(
            iterator: new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            mode: \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                \rmdir($file->getPathname());

                continue;
            }

            \unlink($file->getPathname());
        }

        \rmdir($this->directory);
    }
}
