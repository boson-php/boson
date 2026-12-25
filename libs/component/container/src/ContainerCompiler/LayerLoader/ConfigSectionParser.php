<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Boson\Component\Container\Exception\InvalidContextException;
use Boson\Component\Container\Exception\UnknownContextException;

/**
 * Splits the content of configuration files into sections of contexts.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ConfigSectionParser
{
    public const string CONTEXT_PREFIX = 'ctx@';

    /**
     * The prefix is defined by Symfony and cannot be changed.
     */
    private const string ENVIRONMENT_PREFIX = 'when@';

    public function __construct(
        /**
         * The names of all known contexts.
         *
         * @var non-empty-list<non-empty-string>
         */
        public array $contexts,
        private ?string $environment = null,
        /**
         * The beginning of the section name, followed by the name of the context.
         *
         * @var non-empty-string
         */
        private string $contextPrefix = self::CONTEXT_PREFIX,
    ) {}

    /**
     * Returns the sections of all contexts for the current environment.
     *
     * @return non-empty-list<ConfigSection>
     * @throws InvalidContextException in case of the section is not allowed
     * @throws UnknownContextException in case of the context is not defined
     */
    public function parse(ConfigSection $section, string $file): array
    {
        $result = [new ConfigSection($this->getOwnContent($section), $section->context)];

        // The sections of the environment are the last ones, because they
        // override the common ones regardless of the order in the file
        $children = [
            ...$this->getContextSections($section, $file),
            ...$this->getEnvironmentSections($section, $file),
        ];

        foreach ($children as $child) {
            $result = [...$result, ...$this->parse($child, $file)];
        }

        return $result;
    }

    /**
     * Returns the content of the section without the nested ones.
     *
     * @return array<array-key, mixed>
     */
    private function getOwnContent(ConfigSection $section): array
    {
        $content = [];

        foreach ($section->content as $key => $value) {
            if (!$this->isNestedSection((string) $key)) {
                $content[$key] = $value;
            }
        }

        return $content;
    }

    private function isNestedSection(string $name): bool
    {
        return \str_starts_with($name, $this->contextPrefix)
            || \str_starts_with($name, self::ENVIRONMENT_PREFIX);
    }

    /**
     * @return list<ConfigSection>
     */
    private function getContextSections(ConfigSection $section, string $file): array
    {
        $sections = [];

        foreach ($section->content as $key => $value) {
            $name = (string) $key;

            if (!\str_starts_with($name, $this->contextPrefix)) {
                continue;
            }

            $sections[] = new ConfigSection(
                content: $this->getSectionContent($name, $value, $file),
                context: $this->getSectionContext($name, $section, $file),
            )->inherit($section);
        }

        return $sections;
    }

    /**
     * @return list<ConfigSection>
     */
    private function getEnvironmentSections(ConfigSection $section, string $file): array
    {
        $name = self::ENVIRONMENT_PREFIX . $this->environment;

        if ($this->environment === null || !isset($section->content[$name])) {
            return [];
        }

        return [new ConfigSection(
            content: $this->getSectionContent($name, $section->content[$name], $file),
            context: $section->context,
        )];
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
        $context = \substr($name, \strlen($this->contextPrefix));

        if ($parent->context !== null) {
            throw InvalidContextException::becauseSectionIsNested($name, $file, $parent->context);
        }

        if (!\in_array($context, $this->contexts, true)) {
            throw UnknownContextException::becauseContextIsNotDefined($context, $file, $this->contexts);
        }

        return $context;
    }
}
