<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

/**
 * A part of the configuration file.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ConfigSection
{
    /**
     * The key of the list of services.
     */
    public const string SERVICES_KEY = 'services';

    /**
     * The key of the list of imported files.
     */
    private const string IMPORTS_KEY = 'imports';

    /**
     * The keys of the list of services whose options
     * are inherited from the parent section.
     *
     * @var non-empty-list<non-empty-string>
     */
    private const array INHERITED_KEYS = ['_defaults'];

    /**
     * The options of the inherited keys that stay in the parent section.
     *
     * Symfony rejects bindings that are not used by any service of the container.
     *
     * @var list<non-empty-string>
     */
    private const array NOT_INHERITED_OPTIONS = ['bind'];

    /**
     * Gets {@see true} in case of the section is not limited to any context.
     */
    public bool $isCommon {
        get => $this->context === null;
    }

    /**
     * The section that contains only the imports of this one, or
     * {@see null} in case of there are no imports.
     */
    public ?self $imports {
        get {
            if (!isset($this->content[self::IMPORTS_KEY])) {
                return null;
            }

            return new self([self::IMPORTS_KEY => $this->content[self::IMPORTS_KEY]], $this->context);
        }
    }

    public function __construct(
        /**
         * @var array<array-key, mixed>
         */
        public readonly array $content,
        /**
         * The name of the context to which the section is limited, or
         * {@see null} in case of it is common to all contexts.
         *
         * @var non-empty-string|null
         */
        public readonly ?string $context,
    ) {}

    /**
     * Returns the section supplemented by the inherited options of the parent one.
     */
    public function inherit(self $parent): self
    {
        $services = $this->content[self::SERVICES_KEY] ?? null;
        $parentServices = $parent->content[self::SERVICES_KEY] ?? null;

        if (!\is_array($services) || !\is_array($parentServices)) {
            return $this;
        }

        foreach (self::INHERITED_KEYS as $key) {
            $services += [$key => []];
            $services[$key] = $this->inheritOptions($services[$key], $parentServices[$key] ?? []);
        }

        return new self([self::SERVICES_KEY => $services] + $this->content, $this->context);
    }

    /**
     * Returns the options supplemented by those of the parent
     * section, invalid ones are left for Symfony to report.
     */
    private function inheritOptions(mixed $options, mixed $parent): mixed
    {
        if (!\is_array($options) || !\is_array($parent)) {
            return $options;
        }

        return $options + \array_diff_key($parent, \array_flip(self::NOT_INHERITED_OPTIONS));
    }
}
