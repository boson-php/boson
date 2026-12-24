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
     * The identifier under which descendants see the container of this layer.
     *
     * @var non-empty-string
     */
    public string $id {
        get => self::ID_PREFIX . $this->context->name;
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
     * The list of direct descendants.
     *
     * @var list<Layer>
     */
    public readonly array $children;

    /**
     * @param array<non-empty-string, ContainerBuilder> $containers the containers
     *        of the whole tree, indexed by the context name
     */
    public function __construct(
        public readonly Context $context,
        array $containers,
        private readonly ?self $parent = null,
    ) {
        $this->container = $containers[$context->name];
        $this->children = \array_map(
            fn(Context $child): self => new self($child, $containers, $this),
            $context->contexts,
        );
    }

    /**
     * Returns the nested layer that owns the given service, or
     * {@see null} in case of there is no such layer.
     */
    public function findDescendantByService(string $id): ?self
    {
        foreach ($this->children as $child) {
            // An unused service may have been removed by the compilation
            if ($child->container->has($id) || isset($child->container->getRemovedIds()[$id])) {
                return $child;
            }

            $descendant = $child->findDescendantByService($id);

            if ($descendant !== null) {
                return $descendant;
            }
        }

        return null;
    }
}
