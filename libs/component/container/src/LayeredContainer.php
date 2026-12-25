<?php

declare(strict_types=1);

namespace Boson\Component\Container;

use Boson\Component\Container\Exception\ContainerDisposedException;
use Boson\Component\Container\LayeredContainer\GeneratedContainer;
use Boson\Component\WeakType\WeakSet;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 * The container of a nested layer: an ordinary Symfony container
 * that knows its layer and can be disposed.
 *
 * Provides the public services of the layer and all its ancestors. They can be
 * used only as long as the container exists, so it must be stored next to the
 * code that uses them.
 *
 * ```
 * $window->get(Title::class); // the service of this window
 * $window->get(Database::class); // the service of the application
 *
 * $window->dispose();
 * ```
 *
 * The {@see dispose()} method also disposes all containers nested in this one.
 * The services are only forgotten: none of their methods are called, and
 * services of ancestors are not affected.
 *
 * @api
 */
final class LayeredContainer implements ContainerInterface, DisposableInterface
{
    /**
     * The container of the root layer.
     *
     * @internal
     */
    public self $root {
        get => $this->parent->root ?? $this;
    }

    public private(set) bool $isDisposed = false;

    /**
     * The direct descendants that are still in use.
     *
     * @var WeakSet<LayeredContainer>
     */
    private readonly WeakSet $children;

    /**
     * @internal the container is created by {@see LayeredContainerFactory::create()}
     */
    public function __construct(
        /**
         * The name of the layer.
         *
         * @var non-empty-string
         */
        public readonly string $name,
        /**
         * The identifier under which descendants see the container.
         *
         * @internal
         *
         * @var non-empty-string
         */
        public readonly string $id,
        private readonly GeneratedContainer $container,
        /**
         * The container of the parent layer, or {@see null} if there
         * is none or this container has been disposed.
         *
         * @internal
         */
        public private(set) ?self $parent = null,
    ) {
        $this->children = new WeakSet();

        $parent?->children->attach($this);
    }

    public function set(string $id, ?object $service): void
    {
        $this->isUsableOrFail();

        $this->container->set($id, $service);
    }

    public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
    {
        $this->isUsableOrFail();

        // The generated container stays usable after this one has been
        // disposed and would silently create the services again
        if ($id !== GeneratedContainer::SELF_ID) {
            return $this->container->get($id, $invalidBehavior);
        }

        if ($invalidBehavior !== self::EXCEPTION_ON_INVALID_REFERENCE) {
            return null;
        }

        throw new ServiceNotFoundException($id);
    }

    public function has(string $id): bool
    {
        return !$this->isDisposed
            && $id !== GeneratedContainer::SELF_ID
            && $this->container->has($id);
    }

    public function initialized(string $id): bool
    {
        return $this->container->initialized($id);
    }

    /**
     * @return array<array-key, mixed>|bool|string|int|float|\UnitEnum|null
     */
    public function getParameter(string $name): array|bool|string|int|float|\UnitEnum|null
    {
        $this->isUsableOrFail();

        return $this->container->getParameter($name);
    }

    public function hasParameter(string $name): bool
    {
        return !$this->isDisposed
            && $this->container->hasParameter($name);
    }

    /**
     * @param array<array-key, mixed>|bool|string|int|float|\UnitEnum|null $value
     */
    public function setParameter(string $name, array|bool|string|int|float|\UnitEnum|null $value): void
    {
        $this->container->setParameter($name, $value);
    }

    public function dispose(): void
    {
        // The services may still need containers of all
        // ancestors while they are being destroyed
        foreach ($this->children as $child) {
            $child->dispose();
        }

        $this->isDisposed = true;
        $this->container->clear();
        $this->parent = null;
    }

    private function isUsableOrFail(): void
    {
        if (!$this->isDisposed) {
            return;
        }

        throw ContainerDisposedException::becauseContainerIsDisposed($this->name);
    }

    // An exception is not enough here: the copy already exists at that
    // moment, and its destructor frees the services of the original
    private function __clone() {}

    public function __destruct()
    {
        $this->dispose();
    }
}
