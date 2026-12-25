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
        $content = $contexts = $environments = [];

        foreach ($section->content as $key => $value) {
            $name = (string) $key;

            if (\str_starts_with($name, $this->contextPrefix)) {
                $contexts[] = new ConfigSection(
                    content: $this->getSectionContent($name, $value, $file),
                    context: $this->getSectionContext($name, $section, $file),
                )->inherit($section);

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
            $result = [...$result, ...$this->parse($nested, $file)];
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
