<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

/**
 * A mode: the ordered bricks a CRUD is made of, and the defaults of its options.
 *
 * The five modes of the skeleton are presets the bundle ships; a project writes its own with the
 * same keys, usually by extending one of them.
 */
final readonly class Preset
{
    /**
     * @param array<string, Brick>  $bricks  in generation order
     * @param array<string, string> $options defaults a command-line option or the configuration overrides
     */
    public function __construct(
        public string $name,
        public array $bricks,
        public array $options = [],
        public ?string $description = null,
        public bool $abstract = false,
        public ?string $extends = null,
    ) {
    }

    public function brick(string $name): ?Brick
    {
        return $this->bricks[$name] ?? null;
    }

    /**
     * @return list<string> the groups its bricks declare, for `--only`
     */
    public function groups(): array
    {
        $groups = [];
        foreach ($this->bricks as $brick) {
            if (null !== $brick->group) {
                $groups[$brick->group] = true;
            }
        }

        return array_keys($groups);
    }
}
