<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\ContextLoaderFactory;

/**
 * A part of the configuration file that does not contain nested sections.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ConfigSection
{
    public function __construct(
        /**
         * @var array<array-key, mixed>
         */
        public array $content,
        /**
         * The name of the context to which the section is limited, or
         * {@see null} in case of it is common to all contexts.
         *
         * @var non-empty-string|null
         */
        public ?string $context,
    ) {}
}
