<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * One piece of a CRUD: a template rendered to a path, and what it adds to files it does not own.
 *
 * A brick may have no file of its own (a snippet, constants added elsewhere), but then it has
 * additions: a brick that does nothing is refused when the preset is read.
 */
final readonly class Brick
{
    /**
     * @param string|null    $template  the template, relative to a templates directory
     * @param string|null    $target    the path pattern of the file it writes, relative to the project
     * @param bool           $enabled   on by default; `--with` turns an optional one on, `--no-<name>`
     *                                  turns one off
     * @param list<string>   $requires  bricks it names in its code: off without them
     * @param list<string>   $packages  Composer packages it needs: off, and reported, without them
     * @param list<Addition> $additions
     */
    public function __construct(
        public string $name,
        public ?string $template = null,
        public ?string $target = null,
        public bool $enabled = true,
        public ?string $group = null,
        public array $requires = [],
        public array $packages = [],
        public array $additions = [],
        public ?string $description = null,
    ) {
        if ((null === $template) !== (null === $target)) {
            throw new CrudException(\sprintf('The brick "%s" needs both a template and a target, or neither.', $name));
        }

        if (null === $template && [] === $additions) {
            throw new CrudException(\sprintf('The brick "%s" writes no file and adds nothing.', $name));
        }
    }

    public function writesFile(): bool
    {
        return null !== $this->target;
    }

    /**
     * This brick with a definition laid over it: only the keys the definition sets change.
     *
     * @param array<string, mixed> $definition
     */
    public function with(array $definition): self
    {
        return self::fromArray($this->name, $definition, $this);
    }

    /**
     * @param array<string, mixed> $definition
     */
    public static function fromArray(string $name, array $definition, ?self $base = null): self
    {
        $string = static fn (string $key, ?string $default): ?string => \array_key_exists($key, $definition) ? (\is_string($definition[$key]) ? $definition[$key] : null) : $default;

        $additions = $base->additions ?? [];
        if (\array_key_exists('additions', $definition)) {
            $additions = [];
            foreach ((array) $definition['additions'] as $addition) {
                if (!\is_array($addition)) {
                    throw new CrudException(\sprintf('The brick "%s" lists an addition that is not a map.', $name));
                }
                $additions[] = Addition::fromArray(Definition::map($addition));
            }
        }

        return new self(
            $name,
            $string('template', $base?->template),
            $string('target', $base?->target),
            \array_key_exists('enabled', $definition) ? (bool) $definition['enabled'] : ($base->enabled ?? true),
            $string('group', $base?->group),
            self::strings($definition, 'requires', $base->requires ?? []),
            self::strings($definition, 'packages', $base->packages ?? []),
            $additions,
            $string('description', $base?->description),
        );
    }

    /**
     * @param array<string, mixed> $definition
     * @param list<string>         $default
     *
     * @return list<string>
     */
    private static function strings(array $definition, string $key, array $default): array
    {
        if (!\array_key_exists($key, $definition)) {
            return $default;
        }

        return array_values(array_filter((array) $definition[$key], \is_string(...)));
    }
}
