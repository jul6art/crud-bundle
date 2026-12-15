<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

/**
 * The bricks of this run — `$bricks` in a template: `$bricks->has('export')` decides whether the
 * controller carries the export route.
 */
final readonly class BrickSet
{
    /**
     * @param list<string> $names
     */
    public function __construct(private array $names)
    {
    }

    public function has(string $brick): bool
    {
        return \in_array($brick, $this->names, true);
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return $this->names;
    }
}
