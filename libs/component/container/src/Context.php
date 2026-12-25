<?php

declare(strict_types=1);

namespace Boson\Component\Container;

use Boson\Component\Container\Exception\InvalidContextException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Describes a named layer of services with its own lifetime
 * and the layers nested in it.
 *
 * ```
 * new Context('app', contexts: [
 *     new Context('window', services: [Window::class]),
 * ]);
 * ```
 *
 * @api
 */
final class Context
{
    /**
     * The names of this context and all contexts nested in it.
     *
     * @var non-empty-list<non-empty-string>
     */
    public array $names {
        get {
            $names = [$this->name];

            foreach ($this->contexts as $context) {
                $names = [...$names, ...$context->names];
            }

            return $names;
        }
    }

    /**
     * @throws InvalidContextException in case of the name is not unique
     */
    public function __construct(
        /**
         * The name of the context, unique among the whole tree.
         *
         * @var non-empty-string
         */
        public readonly string $name,
        /**
         * The list of external objects that every instance of the
         * context receives when it is created.
         *
         * @var list<class-string>
         */
        public readonly array $services = [],
        /**
         * The list of contexts nested in this one.
         *
         * @var list<Context>
         */
        public readonly array $contexts = [],
        /**
         * The function that sets up the container of the context
         * before the configuration files are loaded.
         *
         * @var (\Closure(ContainerBuilder): void)|null
         */
        public readonly ?\Closure $configure = null,
    ) {
        self::namesAreUniqueOrFail($this->names);
    }

    /**
     * @param non-empty-list<non-empty-string> $names
     */
    private static function namesAreUniqueOrFail(array $names): void
    {
        $duplicates = \array_diff_key($names, \array_unique($names));

        if ($duplicates === []) {
            return;
        }

        throw InvalidContextException::becauseNameIsNotUnique(\array_first($duplicates));
    }
}
