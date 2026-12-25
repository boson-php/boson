<?php

declare(strict_types=1);

namespace Boson\Component\Container\LayeredContainer;

use Boson\Component\Container\LayeredContainer;

/**
 * Describes how to create containers of the compiled layer.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class LayerBlueprint
{
    public function __construct(
        /**
         * The name of the layer.
         *
         * @var non-empty-string
         */
        public string $name,
        /**
         * The name of the parent layer, or {@see null} for the root one.
         *
         * @var non-empty-string|null
         */
        public ?string $parent,
        /**
         * The identifier under which descendants see the container.
         *
         * @var non-empty-string
         */
        private string $id,
        /**
         * The class of the container.
         *
         * @var class-string<GeneratedContainer>
         */
        private string $class,
    ) {}

    /**
     * Creates the container nested in the given one.
     */
    public function createContainer(?LayeredContainer $parent = null): LayeredContainer
    {
        $container = new $this->class();

        for ($ancestor = $parent; $ancestor !== null; $ancestor = $ancestor->parent) {
            $container->set($ancestor->id, $ancestor);
        }

        return new LayeredContainer(
            name: $this->name,
            id: $this->id,
            container: $container,
            parent: $parent,
        );
    }

    /**
     * @param array{
     *     name: non-empty-string,
     *     parent: non-empty-string|null,
     *     id: non-empty-string,
     *     class: class-string<GeneratedContainer>
     * } $properties
     */
    public static function __set_state(array $properties): self
    {
        return new self(...$properties);
    }
}
