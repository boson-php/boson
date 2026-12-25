<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Boson\Component\Container\Exception\InvalidContextException;
use Boson\Component\Container\Exception\UnknownContextException;

/**
 * Selects the parts of configuration files that belong to the context.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class ContextSlicer
{
    /**
     * Gets {@see true} in case of the content without an
     * explicit context belongs to the current one.
     */
    public bool $isDefaultContext {
        get => !$this->isCommon || $this->position === 0;
    }

    /**
     * Gets {@see false} while loading files that
     * belong to the current context as a whole.
     */
    private bool $isCommon = true;

    /**
     * The position of the context in the tree, zero for the root one.
     *
     * @var int<0, max>
     */
    private int $position {
        // The current context is always one of the known ones
        // @phpstan-ignore return.type
        get => \array_search($this->context, $this->parser->contexts, true);
    }

    public function __construct(
        /**
         * The name of the current context.
         *
         * @var non-empty-string
         */
        public readonly string $context,
        private readonly ConfigSectionParser $parser,
    ) {}

    /**
     * Returns the sections of the context, indexed
     * by their positions in the file.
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

        foreach ($this->parser->parse(new ConfigSection($content, $context), $file) as $position => $section) {
            $selected = $this->select($section);

            if ($selected !== null) {
                $result[$position] = $selected;
            }
        }

        return $result;
    }

    /**
     * Returns the spelling of the path that is unique among
     * all sections of the file in all contexts.
     *
     * @param int<0, max> $section the position of the section in the file
     */
    public function createSectionPath(string $path, int $section = 0): string
    {
        return SectionPath::create($path, $section * \count($this->parser->contexts) + $this->position);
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
        if ($section->context === $this->context || ($section->context === null && $this->isDefaultContext)) {
            return $section;
        }

        if ($section->context !== null) {
            return null;
        }

        // The imported files may contain sections of this context
        return $section->imports;
    }
}
