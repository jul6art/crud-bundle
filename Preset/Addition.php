<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * What a brick adds to a file it does not own.
 *
 * Six kinds, every one of them additive: an addition never rewrites what is there. A member of the
 * same name that differs is left alone and reported, with what would have been added.
 *
 * - `constant`  — constants in a class (`constants: {NAME: value}`);
 * - `attribute` — attributes on a class, rendered from a template (`template`, `uses`);
 * - `trait`, `interface` — a trait used, an interface implemented (`name`);
 * - `yaml`      — top-level keys appended to a YAML file (`file`, `template`), the rest of the
 *                 file — its comments included — left byte for byte;
 * - `snippet`   — code rendered from a template and shown to paste (`template`, `label`): what
 *                 cannot be added without risk, such as a method body or a policy.
 */
final readonly class Addition
{
    public const array KINDS = ['constant', 'attribute', 'trait', 'interface', 'yaml', 'snippet'];

    /**
     * @param string                $kind           one of {@see KINDS}
     * @param string|null           $class          the class edited: `entity`, `brick:<name>`, or a class
     *                                              name pattern such as `{root}\Security\PermissionCodes`
     * @param array<string, string> $constants      for `constant`: name pattern => value pattern
     * @param string|null           $template       for `attribute`, `yaml` and `snippet`
     * @param list<string>          $uses           for `attribute`: the classes its code names
     * @param string|null           $name           for `trait` and `interface`: the class name pattern
     * @param string|null           $file           for `yaml`: the path pattern of the file, `{locale}` allowed
     * @param string|null           $label          for `snippet`: where it goes, for the person pasting it
     * @param bool                  $unlessResource for `attribute`: left out when API Platform already
     *                                              exposes the class, by whatever means
     */
    public function __construct(
        public string $kind,
        public ?string $class = null,
        public array $constants = [],
        public ?string $template = null,
        public array $uses = [],
        public ?string $name = null,
        public ?string $file = null,
        public ?string $label = null,
        public bool $unlessResource = false,
    ) {
        $missing = match ($kind) {
            'constant' => null === $class || [] === $constants ? 'class and constants' : null,
            'attribute' => null === $class || null === $template ? 'class and template' : null,
            'trait', 'interface' => null === $class || null === $name ? 'class and name' : null,
            'yaml' => null === $file || null === $template ? 'file and template' : null,
            'snippet' => null === $template ? 'template' : null,
            default => throw new CrudException(\sprintf('Unknown addition kind "%s": expected one of %s.', $kind, implode(', ', self::KINDS))),
        };

        if (null !== $missing) {
            throw new CrudException(\sprintf('An addition of kind "%s" needs %s.', $kind, $missing));
        }
    }

    /**
     * @param array<string, mixed> $definition
     */
    public static function fromArray(array $definition): self
    {
        $string = static fn (string $key): ?string => isset($definition[$key]) && \is_string($definition[$key]) ? $definition[$key] : null;
        $constants = [];
        foreach ((array) ($definition['constants'] ?? []) as $name => $value) {
            $constants[(string) $name] = \is_scalar($value) ? (string) $value : '';
        }

        return new self(
            $string('kind') ?? '',
            $string('class'),
            $constants,
            $string('template'),
            array_values(array_map(strval(...), array_filter((array) ($definition['uses'] ?? []), \is_string(...)))),
            $string('name'),
            $string('file'),
            $string('label'),
            (bool) ($definition['unless_resource'] ?? false),
        );
    }
}
