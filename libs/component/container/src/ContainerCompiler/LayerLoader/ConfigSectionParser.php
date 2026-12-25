<?php

declare(strict_types=1);

namespace Boson\Component\Container\ContainerCompiler\LayerLoader;

use Boson\Component\Container\Exception\InvalidLayerException;
use Boson\Component\Container\Exception\UnknownLayerException;

/**
 * Splits the content of configuration files into sections of layers.
 *
 * @internal this is an internal library class, please do not use it in your code
 */
final readonly class ConfigSectionParser
{
    public const string LAYER_PREFIX = 'layer@';

    /**
     * The prefix is defined by Symfony and cannot be changed.
     */
    private const string ENVIRONMENT_PREFIX = 'when@';

    public function __construct(
        /**
         * The names of all known layers.
         *
         * @var non-empty-list<non-empty-string>
         */
        public array $layers,
        private ?string $environment = null,
        /**
         * The beginning of the section name, followed by the name of the layer.
         *
         * @var non-empty-string
         */
        private string $layerPrefix = self::LAYER_PREFIX,
    ) {}

    /**
     * Returns the sections of all layers for the current environment.
     *
     * @return non-empty-list<ConfigSection>
     * @throws InvalidLayerException in case of the section is not allowed
     * @throws UnknownLayerException in case of the layer is not defined
     */
    public function parse(ConfigSection $section, string $file): array
    {
        $result = [new ConfigSection($this->getOwnContent($section), $section->layer)];

        // The sections of the environment are the last ones, because they
        // override the common ones regardless of the order in the file
        $children = [
            ...$this->getLayerSections($section, $file),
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
        return \str_starts_with($name, $this->layerPrefix)
            || \str_starts_with($name, self::ENVIRONMENT_PREFIX);
    }

    /**
     * @return list<ConfigSection>
     */
    private function getLayerSections(ConfigSection $section, string $file): array
    {
        $sections = [];

        foreach ($section->content as $key => $value) {
            $name = (string) $key;

            if (!\str_starts_with($name, $this->layerPrefix)) {
                continue;
            }

            $sections[] = new ConfigSection(
                content: $this->getSectionContent($name, $value, $file),
                layer: $this->getSectionLayer($name, $section, $file),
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
            layer: $section->layer,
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

        throw InvalidLayerException::becauseSectionIsNotArray($name, $file);
    }

    /**
     * @return non-empty-string
     */
    private function getSectionLayer(string $name, ConfigSection $parent, string $file): string
    {
        $layer = \substr($name, \strlen($this->layerPrefix));

        if ($parent->layer !== null) {
            throw InvalidLayerException::becauseSectionIsNested($name, $file, $parent->layer);
        }

        if (!\in_array($layer, $this->layers, true)) {
            throw UnknownLayerException::becauseLayerIsNotDefined($layer, $file, $this->layers);
        }

        return $layer;
    }
}
