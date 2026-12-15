<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Preset;

/**
 * A map read from YAML or from the configuration, its keys made strings: what the preset classes
 * read, whatever the parser handed over.
 */
final class Definition
{
    /**
     * @return array<string, mixed>
     */
    public static function map(mixed $value): array
    {
        $map = [];
        foreach (\is_array($value) ? $value : [] as $key => $item) {
            $map[(string) $key] = $item;
        }

        return $map;
    }
}
