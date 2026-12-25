<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\ContextLoaderFactory;

use Boson\Component\Container\Context;
use Boson\Component\Container\Exception\InvalidContextException;
use Boson\Component\Container\Exception\UnknownContextException;

/**
 * Selects the parts of configuration files that belong to the context.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ContextSlicer
{
    private const string CONTEXT_PREFIX = 'ctx@';

    private const string ENVIRONMENT_PREFIX = 'when@';

    /**
     * Gets {@see false} while loading files that
     * belong to the current context as a whole.
     */
    public private(set) bool $isCommon = true;

    public bool $isRoot {
        get => $this->context === $this->root->name;
    }

    /**
     * The position of the context in the tree, zero for the root one.
     *
     * @var int<0, max>
     */
    public int $position {
        get => (int) \array_search($this->context, $this->root->names, true);
    }

    public function __construct(
        private readonly Context $root,
        /**
         * @var non-empty-string
         */
        public readonly string $context,
        private readonly ?string $environment = null,
    ) {}

    /**
     * Returns the sections of the context, indexed by the numbers
     * that are unique among the sections of all contexts.
     *
     * @param array<array-key, mixed> $content
     *
     * @return array<int<0, max>, ConfigSection>
     * @throws InvalidContextException in case of the section is not allowed
     * @throws UnknownContextException in case of the context is not defined
     */
    public function slice(array $content, string $file): array
    {
        $context = null;

        if (!$this->isCommon) {
            $context = $this->context;
        }

        $result = [];

        foreach ($this->split(new ConfigSection($content, $context), $file) as $position => $section) {
            $section = $this->select($section);

            if ($section !== null) {
                $result[$position * \count($this->root->names) + $this->position] = $section;
            }
        }

        return $result;
    }

    /**
     * Executes the action, all files loaded by it belong to the current context.
     *
     * @param \Closure(): void $action
     */
    public function executeInContext(\Closure $action): void
    {
        $isCommon = $this->isCommon;
        $this->isCommon = false;

        try {
            $action();
        } finally {
            $this->isCommon = $isCommon;
        }
    }

    private function select(ConfigSection $section): ?ConfigSection
    {
        if ($section->context === $this->context || ($section->context === null && $this->isRoot)) {
            return $section;
        }

        // The imported files may contain sections of this context
        if ($section->context === null && isset($section->content['imports'])) {
            return new ConfigSection(['imports' => $section->content['imports']], null);
        }

        return null;
    }

    /**
     * Returns the sections of all contexts for the current environment.
     *
     * @return non-empty-list<ConfigSection>
     */
    private function split(ConfigSection $section, string $file): array
    {
        $content = $contexts = $environments = [];

        foreach ($section->content as $key => $value) {
            $name = (string) $key;

            if (\str_starts_with($name, self::CONTEXT_PREFIX)) {
                $contexts[] = new ConfigSection(
                    content: $this->getSectionContent($name, $value, $file),
                    context: $this->getSectionContext($name, $section, $file),
                );

                continue;
            }

            if (!\str_starts_with($name, self::ENVIRONMENT_PREFIX)) {
                $content[$key] = $value;

                continue;
            }

            if ($this->environment !== null && $name === self::ENVIRONMENT_PREFIX . $this->environment) {
                $environments[] = new ConfigSection(
                    content: $this->getSectionContent($name, $value, $file),
                    context: $section->context,
                );
            }
        }

        $result = [new ConfigSection($content, $section->context)];

        // The sections of the environment are the last ones, because they
        // override the common ones regardless of the order in the file
        foreach ([...$contexts, ...$environments] as $nested) {
            $result = [...$result, ...$this->split($nested, $file)];
        }

        return $result;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function getSectionContent(string $name, mixed $value, string $file): array
    {
        $value ??= [];

        if (\is_array($value)) {
            return $value;
        }

        throw InvalidContextException::becauseSectionIsNotArray($name, $file);
    }

    /**
     * @return non-empty-string
     */
    private function getSectionContext(string $name, ConfigSection $parent, string $file): string
    {
        $context = \substr($name, \strlen(self::CONTEXT_PREFIX));

        if ($parent->context !== null) {
            throw InvalidContextException::becauseSectionIsNested($name, $file, $parent->context);
        }

        if ($context === $this->root->name) {
            throw InvalidContextException::becauseSectionBelongsToRoot($name, $file);
        }

        if ($context === '' || !\in_array($context, $this->root->names, true)) {
            throw UnknownContextException::becauseContextIsNotDefined($context, $file, $this->root->names);
        }

        return $context;
    }
}
