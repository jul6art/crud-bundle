<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Model\EntityModel;
use Jul6Art\CrudBundle\Preset\Brick;
use Jul6Art\CrudBundle\Preset\Preset;

/**
 * Everything one generation knows: the entity, the preset, the bricks switched on, the module, the
 * options and the locales. Built once by the command, read by the planner and every template.
 */
final readonly class Context
{
    /**
     * @param list<string>         $enabled the bricks this run generates, in preset order
     * @param array<string, mixed> $options route_prefix, tenant, autocomplete…
     * @param list<string>         $locales the locales a per-locale file is written for
     */
    public function __construct(
        public EntityModel $entity,
        public Preset $preset,
        public array $enabled,
        public ?string $module,
        public array $options,
        public array $locales,
        public string $rootNamespace,
        public string $projectDir,
        public string $modulePath = 'Modules/{Module}',
    ) {
    }

    public function isEnabled(string $brick): bool
    {
        return \in_array($brick, $this->enabled, true);
    }

    /**
     * @return list<Brick> the enabled bricks, in preset order
     */
    public function bricks(): array
    {
        $bricks = [];
        foreach ($this->preset->bricks as $name => $brick) {
            if ($this->isEnabled($name)) {
                $bricks[] = $brick;
            }
        }

        return $bricks;
    }

    public function option(string $name, string $default = ''): string
    {
        $value = $this->options[$name] ?? null;

        return \is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @return list<string>
     */
    public function listOption(string $name): array
    {
        $value = $this->options[$name] ?? [];

        return array_values(array_map(strval(...), array_filter(\is_array($value) ? $value : explode(',', (string) (\is_scalar($value) ? $value : '')), static fn (mixed $item): bool => \is_string($item) && '' !== trim($item))));
    }
}
