<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Boson\Component\Container\Exception\InvalidLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;

/**
 * Selects the parts of configuration files that belong to the layer.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final class LayerSlicer
{
    /**
     * Gets {@see true} in case of the content without an
     * explicit layer belongs to the current one.
     */
    public bool $isDefaultLayer {
        get => $this->owner !== null || $this->position === 0;
    }

    /**
     * The name of the layer to which the files being loaded belong as
     * a whole, or {@see null} in case of they are common to all layers.
     *
     * @var non-empty-string|null
     */
    private ?string $owner = null;

    /**
     * The position of the layer in the tree, zero for the root one.
     *
     * @var int<0, max>
     */
    private int $position {
        // The current layer is always one of the known ones
        // @phpstan-ignore return.type
        get => \array_search($this->layer, $this->parser->layers, true);
    }

    public function __construct(
        /**
         * The name of the current layer.
         *
         * @var non-empty-string
         */
        public readonly string $layer,
        private readonly ConfigSectionParser $parser,
    ) {}

    /**
     * Returns the sections of the layer, indexed
     * by their positions in the file.
     *
     * @param array<array-key, mixed> $content
     *
     * @return array<int<0, max>, ConfigSection>
     * @throws InvalidLayerException in case of the section is not allowed
     * @throws UnknownLayerException in case of the layer is not defined
     */
    public function slice(array $content, string $file): array
    {
        $result = [];

        foreach ($this->parser->parse(new ConfigSection($content, $this->owner), $file) as $position => $section) {
            $selected = $this->select($section);

            if ($selected !== null) {
                $result[$position] = $selected;
            }
        }

        return $result;
    }

    /**
     * Returns the spelling of the path that is unique among
     * all sections of the file in all layers.
     *
     * @param int<0, max> $section the position of the section in the file
     */
    public function createSectionPath(string $path, int $section = 0): string
    {
        return SectionPath::create($path, $section * \count($this->parser->layers) + $this->position);
    }

    /**
     * Executes the action, all files loaded by it belong to the current layer.
     *
     * @param \Closure(): void $action
     */
    public function executeInLayer(\Closure $action): void
    {
        $owner = $this->owner;
        $this->owner = $this->layer;

        try {
            $action();
        } finally {
            $this->owner = $owner;
        }
    }

    /**
     * Returns the part of the section that belongs to the layer, or
     * {@see null} in case of there is no such part.
     */
    private function select(ConfigSection $section): ?ConfigSection
    {
        if ($section->isCommon && !$this->isDefaultLayer) {
            // The imported files may contain sections of this layer
            return $section->imports;
        }

        if ($section->isCommon || $section->layer === $this->layer) {
            return $section;
        }

        return null;
    }
}
