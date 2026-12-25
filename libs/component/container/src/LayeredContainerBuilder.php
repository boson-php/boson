<?php

declare(strict_types=1);

namespace Boson\Component\Container;

use Boson\Component\Container\ContainerCompiler\LayerDeclaration;
use Boson\Component\Container\ContainerCompiler\LayerLoader;
use Boson\Component\Container\ContainerCompiler\LayerLoader\LayerFileLoaderFactory;
use Boson\Component\Container\Exception\ContainerException;
use Boson\Component\Container\Exception\InvalidLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;
use Boson\Component\Container\LayeredContainerBuilder\CompiledFile;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\ExceptionInterface;
use Symfony\Component\Filesystem\Exception\IOException;

/**
 * Describes layers of services and compiles their containers.
 *
 * ```
 * $factory = new LayeredContainerBuilder([__DIR__ . '/config/services.yaml'])
 *     ->withAddedLayer('window')
 *     ->withAddedLayer('webview', parent: 'window')
 *     ->build();
 * ```
 *
 * @api
 */
final class LayeredContainerBuilder
{
    private const string ROOT_NAME = 'root';

    private const string FILE_NAME = 'container.php';

    private const string NAMESPACE_PREFIX = __NAMESPACE__ . '\Generated\Build';

    private LayerDeclaration $root;

    public function __construct(
        /**
         * The list of absolute paths to configuration files, common to all layers.
         *
         * @var non-empty-list<non-empty-string>
         */
        private readonly array $files,
        /**
         * The name of the environment used by "when@<env>" sections.
         *
         * @var non-empty-string|null
         */
        private readonly ?string $environment = null,
        /**
         * Whether the stored containers are compiled again on every {@see build()}.
         */
        private readonly bool $debug = false,
    ) {
        $this->root = new LayerDeclaration(self::ROOT_NAME);
    }

    /**
     * Returns a new builder with one more layer, the current one is not changed.
     *
     * @param non-empty-string $name the name used in the "layer@<name>" section,
     *        the "root" is reserved for the root layer
     * @param non-empty-string|null $parent the already added layer whose services
     *        are available in this one, {@see null} means the root one
     * @param (\Closure(ContainerBuilder): void)|null $configure receives the builder of
     *        this layer before the files are loaded, is not called without compilation
     *
     * @throws InvalidLayerException in case of the name is already used
     * @throws UnknownLayerException in case of the parent has not been added
     */
    public function withAddedLayer(string $name, ?string $parent = null, ?\Closure $configure = null): self
    {
        $parent ??= self::ROOT_NAME;

        if (\in_array($name, $this->root->names, true)) {
            throw InvalidLayerException::becauseNameIsNotUnique($name);
        }

        if (!\in_array($parent, $this->root->names, true)) {
            throw UnknownLayerException::becauseParentIsNotDefined($name, $parent, $this->root->names);
        }

        $self = clone $this;
        $self->root = $this->root->withAddedLayer($parent, new LayerDeclaration($name, configure: $configure));

        return $self;
    }

    /**
     * Returns the factory of containers of all layers.
     *
     * Without the directory, the layers are compiled in memory on every call.
     *
     * With the directory, they are compiled only once, or on every call in
     * the debug mode. While the stored code is being used, the files are not
     * read, the functions that set up the layers are not called, and changes of
     * the builder have no effect. Therefore, each application and each
     * environment needs its own directory.
     *
     * @param non-empty-string|null $directory the directory for the compiled code,
     *        {@see null} means that nothing is written to the disk
     * @param (\Closure(ContainerBuilder): void)|null $configure the same as
     *        in {@see withAddedLayer()}, but for the root layer
     *
     * @throws ContainerException in case of the layers contradict each other
     * @throws ExceptionInterface in case of Symfony rejects the configuration
     * @throws IOException in case of the compiled code cannot be stored
     */
    public function build(?string $directory = null, ?\Closure $configure = null): LayeredContainerFactory
    {
        if ($directory === null) {
            $create = eval($this->compile($configure));

            // The compiler describes the result of the code
            // @phpstan-ignore callable.nonCallable, return.type
            return $create();
        }

        $file = new CompiledFile($directory . '/' . self::FILE_NAME);

        if ($this->debug || !$file->exists) {
            // The paths in the code are relative only to the existing directory
            $file->createDirectory();
            $file->write($this->compile($configure, $file->pathname));
        }

        return $file->createFactory();
    }

    /**
     * @param (\Closure(ContainerBuilder): void)|null $configure
     * @param non-empty-string|null $pathname
     */
    private function compile(?\Closure $configure, ?string $pathname = null): string
    {
        $compiler = new ContainerCompiler(new LayerLoader(new LayerFileLoaderFactory($this->environment)));

        return $compiler->compile(
            declaration: $this->root->withConfiguration($configure),
            files: $this->files,
            // The classes of the previous builds still
            // exist and cannot be declared again
            namespace: self::NAMESPACE_PREFIX . \bin2hex(\random_bytes(8)),
            pathname: $pathname,
        );
    }
}
