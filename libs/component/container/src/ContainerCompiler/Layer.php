<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler;

use Boson\Component\Container\Context;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * A context together with the definitions of its services.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class Layer
{
    /**
     * The prefix of identifiers reserved for the containers of ancestors.
     */
    private const string ID_PREFIX = '.context.';

    /**
     * The name of the context.
     *
     * @var non-empty-string
     */
    public string $name {
        get => $this->context->name;
    }

    /**
     * The identifier under which descendants see the container of this layer.
     *
     * @var non-empty-string
     */
    public string $id {
        get => self::ID_PREFIX . $this->name;
    }

    public readonly ContainerBuilder $container;

    /**
     * The list of ancestors, starting from the nearest one.
     *
     * @var list<Layer>
     */
    public array $ancestors {
        get {
            if ($this->parent === null) {
                return [];
            }

            return [$this->parent, ...$this->parent->ancestors];
        }
    }

    /**
     * The list of all layers nested in this one.
     *
     * @var list<Layer>
     */
    public array $descendants {
        get {
            $descendants = [];

            foreach ($this->children as $child) {
                $descendants = [...$descendants, $child, ...$child->descendants];
            }

            return $descendants;
        }
    }

    /**
     * The list that contains this layer and all layers nested in it.
     *
     * @var non-empty-list<Layer>
     */
    public array $tree {
        get => [$this, ...$this->descendants];
    }

    /**
     * The list of direct descendants.
     *
     * @var list<Layer>
     */
    public readonly array $children;

    public function __construct(
        public readonly Context $context,
        public readonly ?self $parent = null,
    ) {
        $this->container = new ContainerBuilder();

        $children = [];

        foreach ($context->contexts as $child) {
            $children[] = new self($child, $this);
        }

        $this->children = $children;
    }

    /**
     * Returns the ancestor with the given identifier of the container, or
     * {@see null} in case of the layer has no such ancestor.
     */
    public function findAncestorById(string $id): ?self
    {
        return \array_find($this->ancestors, static fn(self $ancestor): bool => $ancestor->id === $id);
    }
}
