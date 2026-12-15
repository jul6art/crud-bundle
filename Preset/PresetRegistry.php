<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

use Jul6Art\CrudBundle\Exception\CrudException;
use Symfony\Component\Yaml\Yaml;

/**
 * Every preset a project can name: the bundle's, then the project's own.
 *
 * The bundle's presets are YAML files under `Resources/presets/`, read with the very keys a project
 * writes under `crud.presets`. That is the point: if the mechanism is enough to write the five modes
 * of the skeleton, it is enough for any layout.
 *
 * A project preset may replace a bundle preset by taking its name; it then starts from nothing
 * unless it says `extends:`.
 */
final class PresetRegistry
{
    /** @var array<string, array<string, mixed>> */
    private array $definitions = [];

    /** @var array<string, Preset> */
    private array $resolved = [];

    /**
     * @param array<string, array<string, mixed>> $projectPresets the `crud.presets` configuration
     */
    public function __construct(
        private readonly string $presetsDir,
        private readonly array $projectPresets = [],
    ) {
    }

    /**
     * @return list<string> the presets a project can choose, abstract ones left out
     */
    public function names(): array
    {
        $names = [];
        foreach ($this->definitions() as $name => $definition) {
            if (!(bool) ($definition['abstract'] ?? false)) {
                $names[] = $name;
            }
        }

        sort($names);

        return $names;
    }

    public function has(string $name): bool
    {
        return isset($this->definitions()[$name]);
    }

    /**
     * Whether the name is one of the bundle's presets that the project did not replace.
     */
    public function isBuiltIn(string $name): bool
    {
        return !isset($this->projectPresets[$name]) && is_file($this->presetsDir.'/'.$name.'.yaml');
    }

    public function get(string $name): Preset
    {
        return $this->resolved[$name] ??= $this->resolve($name, []);
    }

    /**
     * @param list<string> $chain the presets being resolved, to refuse a cycle
     */
    private function resolve(string $name, array $chain): Preset
    {
        $definitions = $this->definitions();

        if (!isset($definitions[$name])) {
            throw new CrudException(\sprintf('Unknown preset "%s". Known presets: %s.', $name, implode(', ', $this->names())));
        }

        if (\in_array($name, $chain, true)) {
            throw new CrudException(\sprintf('The presets extend each other in a circle: %s.', implode(' → ', [...$chain, $name])));
        }

        $definition = $definitions[$name];
        $extends = isset($definition['extends']) && \is_string($definition['extends']) ? $definition['extends'] : null;
        $parent = null === $extends ? null : $this->resolve($extends, [...$chain, $name]);

        $bricks = $parent->bricks ?? [];
        foreach ((array) ($definition['remove'] ?? []) as $removed) {
            if (!\is_string($removed) || !isset($bricks[$removed])) {
                throw new CrudException(\sprintf('The preset "%s" removes "%s", which %s does not have.', $name, \is_scalar($removed) ? (string) $removed : '?', $extends ?? 'it'));
            }
            unset($bricks[$removed]);
        }

        foreach ((array) ($definition['bricks'] ?? []) as $brickName => $brickDefinition) {
            $brickName = (string) $brickName;
            $brickDefinition ??= [];

            if (!\is_array($brickDefinition)) {
                throw new CrudException(\sprintf('The brick "%s" of the preset "%s" is not a map.', $brickName, $name));
            }
            $bricks[$brickName] = isset($bricks[$brickName])
                ? $bricks[$brickName]->with(Definition::map($brickDefinition))
                : Brick::fromArray($brickName, Definition::map($brickDefinition));
        }

        foreach ($bricks as $brick) {
            foreach ($brick->requires as $required) {
                if (!isset($bricks[$required])) {
                    throw new CrudException(\sprintf('The brick "%s" of the preset "%s" requires "%s", which the preset does not have.', $brick->name, $name, $required));
                }
            }
        }

        $options = $parent->options ?? [];
        foreach ((array) ($definition['options'] ?? []) as $key => $value) {
            $options[(string) $key] = \is_scalar($value) ? (string) $value : '';
        }

        return new Preset(
            $name,
            $bricks,
            $options,
            isset($definition['description']) && \is_string($definition['description']) ? $definition['description'] : $parent?->description,
            (bool) ($definition['abstract'] ?? false),
            $extends,
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function definitions(): array
    {
        if ([] !== $this->definitions) {
            return $this->definitions;
        }

        foreach (glob($this->presetsDir.'/*.yaml') ?: [] as $file) {
            $definition = Yaml::parseFile($file);
            if (!\is_array($definition)) {
                throw new CrudException(\sprintf('The preset file "%s" is not a map.', $file));
            }
            $this->definitions[basename($file, '.yaml')] = Definition::map($definition);
        }

        foreach ($this->projectPresets as $name => $definition) {
            $this->definitions[$name] = Definition::map($definition);
        }

        return $this->definitions;
    }
}
