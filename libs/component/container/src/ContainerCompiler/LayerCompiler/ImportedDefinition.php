<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerCompiler;

use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The definition of a service that is owned by an ancestor.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ImportedDefinition extends Definition
{
    /**
     * The tags that describe how the container has to build a service. They
     * are meaningless here, because the service is built by its owner.
     *
     * @var list<non-empty-string>
     */
    private const array CONSTRUCTION_TAGS = [
        'container.service_locator',
        'container.service_subscriber',
        'container.service_subscriber.locator',
    ];

    /**
     * Gets {@see true} in case of the definition differs from the imported one.
     */
    public bool $isModified {
        get => $this->getArguments() !== [$this->service]
            || $this->getMethodCalls() !== []
            || $this->getProperties() !== []
            || $this->getConfigurator() !== null
            || $this->isShared()
            || !$this->isCreatedByOwner;
    }

    private bool $isCreatedByOwner {
        get {
            $factory = $this->getFactory();

            return \is_array($factory)
                && $factory[0] instanceof Reference
                && (string) $factory[0] === $this->container;
        }
    }

    public function __construct(
        /**
         * The identifier of the service in the owner.
         */
        public readonly string $service,
        /**
         * The name of the context that owns the service.
         *
         * @var non-empty-string
         */
        public readonly string $owner,
        /**
         * The identifier of the container that owns the service.
         *
         * @var non-empty-string
         */
        private readonly string $container,
        Definition $origin,
    ) {
        // The class may be unknown (for example, an external
        // service), but it is required for all services with a factory
        parent::__construct($origin->getClass() ?? 'object', [$service]);

        $this->setFactory([new Reference($container), 'get']);
        $this->setPublic($origin->isPublic());
        $this->setTags(\array_diff_key($origin->getTags(), \array_flip(self::CONSTRUCTION_TAGS)));

        // The sharing is up to the owner: a shared proxy
        // turns its non-shared services into singletons
        $this->setShared(false);
    }
}
