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
            || $this->isLazy()
            || $this->getFactory() !== $this->source;
    }

    public readonly bool $isAutoconfiguredByOwner;

    /**
     * The factory that takes the service from its owner.
     *
     * @var array{Reference, non-empty-string}
     */
    private readonly array $source;

    /**
     * @param non-empty-string $container the identifier of the container that owns the service
     */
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
        string $container,
        Definition $origin,
    ) {
        // The class may be unknown (for example, an external
        // service), but it is required for all services with a factory
        parent::__construct($origin->getClass() ?? 'object', [$service]);

        $this->isAutoconfiguredByOwner = $origin->isAutoconfigured();
        $this->source = [new Reference($container), 'get'];

        $this->setFactory($this->source);
        $this->setPublic($origin->isPublic());
        $this->setTags(\array_diff_key($origin->getTags(), \array_flip(self::CONSTRUCTION_TAGS)));

        // The sharing is up to the owner: a shared proxy
        // turns its non-shared services into singletons
        $this->setShared(false);
    }
}
