<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Describes a layer and the layers nested in it.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class LayerDeclaration
{
    /**
     * The names of this layer and all layers nested in it.
     *
     * @var non-empty-list<non-empty-string>
     */
    public array $names {
        get {
            $names = [$this->name];

            foreach ($this->children as $child) {
                $names = [...$names, ...$child->names];
            }

            return $names;
        }
    }

    public function __construct(
        /**
         * The name of the layer, unique among the whole tree.
         *
         * @var non-empty-string
         */
        public readonly string $name,
        /**
         * The list of layers nested directly in this one.
         *
         * @var list<LayerDeclaration>
         */
        public readonly array $children = [],
        /**
         * The function that sets up the container of the layer
         * before the configuration files are loaded.
         *
         * @var (\Closure(ContainerBuilder): void)|null
         */
        public readonly ?\Closure $configure = null,
    ) {}

    /**
     * @param (\Closure(ContainerBuilder): void)|null $configure
     */
    public function withConfiguration(?\Closure $configure): self
    {
        return new self($this->name, $this->children, $configure);
    }

    /**
     * Returns the same tree with one more layer nested in the given parent.
     */
    public function withAddedLayer(string $parent, self $layer): self
    {
        $children = [];

        foreach ($this->children as $child) {
            $children[] = $child->withAddedLayer($parent, $layer);
        }

        if ($this->name === $parent) {
            $children[] = $layer;
        }

        return new self($this->name, $children, $this->configure);
    }
}
