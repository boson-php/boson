<?php

declare(strict_types=1);

namespace Boson\Component\Container;

use Boson\Component\Container\Exception\ContainerDisposedException;
use Boson\Component\Container\Exception\InvalidParentLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;
use Boson\Component\Container\LayeredContainer\LayerBlueprint;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates containers of layers, nothing is compiled here.
 *
 * @api
 */
final class LayeredContainerFactory
{
    /**
     * The only container of the root layer, lives as long
     * as the factory or any container created by it.
     */
    public ContainerInterface $root {
        get => $this->container;
    }

    private readonly LayeredContainer $container;

    /**
     * @internal the factory is created by {@see LayeredContainerBuilder::build()}
     */
    public function __construct(
        LayerBlueprint $root,
        /**
         * The blueprints of all nested layers.
         *
         * @var list<LayerBlueprint>
         */
        private readonly array $layers = [],
    ) {
        $this->container = $root->createContainer();
    }

    /**
     * Creates a new container of the nested layer.
     *
     * The parent must be a container of exactly the layer passed as "parent"
     * to {@see LayeredContainerBuilder::withAddedLayer()}:
     *
     * ```
     * $factory = $builder
     *     ->withAddedLayer('window')
     *     ->withAddedLayer('webview', parent: 'window')
     *     ->build();
     *
     * $window = $factory->create('window');
     *
     * $factory->create('webview', $window); // OK
     * $factory->create('webview');          // Error: "window" expected, "root" given
     * $factory->create('window', $window);  // Error: "root" expected, "window" given
     * ```
     *
     * @param non-empty-string $name the name of the layer
     * @param LayeredContainer|null $parent the container of the parent
     *        layer. The {@see null} means exactly the {@see $root} container,
     *        the parent is never searched automatically
     * @param array<int|string, object> $services the synthetic services to set, the
     *        identifier is required only if it differs from the class of the object
     *
     * @throws UnknownLayerException in case of there is no such nested layer
     * @throws InvalidParentLayerException in case of the parent belongs
     *         to another layer or to another factory
     * @throws ContainerDisposedException in case of the parent has been disposed
     */
    public function create(
        string $name,
        ?LayeredContainer $parent = null,
        array $services = [],
    ): LayeredContainer {
        $blueprint = $this->getBlueprint($name);
        $parent ??= $this->container;

        $this->parentIsValidOrFail($blueprint, $parent);

        $container = $blueprint->createContainer($parent);

        foreach ($services as $id => $service) {
            if (\is_int($id)) {
                $id = $service::class;
            }

            $container->set($id, $service);
        }

        return $container;
    }

    private function getBlueprint(string $name): LayerBlueprint
    {
        $names = [];

        foreach ($this->layers as $layer) {
            if ($layer->name === $name) {
                return $layer;
            }

            $names[] = $layer->name;
        }

        throw UnknownLayerException::becauseLayerIsNotNested($name, $names);
    }

    private function parentIsValidOrFail(LayerBlueprint $layer, LayeredContainer $parent): void
    {
        if ($parent->name !== $layer->parent) {
            throw InvalidParentLayerException::becauseLayerIsNotParent($layer->name, $layer->parent, $parent->name);
        }

        if ($parent->isDisposed) {
            throw ContainerDisposedException::becauseContainerIsDisposed($parent->name);
        }

        if ($parent->root === $this->container) {
            return;
        }

        throw InvalidParentLayerException::becauseContainerIsForeign($layer->name, $parent->name);
    }
}
