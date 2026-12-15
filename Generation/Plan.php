<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

/**
 * What a run will do, computed whole before anything is written.
 *
 * Every file is rendered and read back while the plan is built: a plan that exists is a plan that
 * can be written. The command shows it, asks, and only then hands it to the {@see Writer}.
 */
final class Plan
{
    /** @var list<PlanEntry> */
    private array $entries = [];

    public function __construct(public readonly Context $context)
    {
    }

    public function add(PlanEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    /**
     * @return list<PlanEntry>
     */
    public function entries(?string $status = null): array
    {
        return null === $status ? $this->entries : array_values(array_filter($this->entries, static fn (PlanEntry $entry): bool => $entry->status === $status));
    }

    /**
     * The entry that writes this path, the last one when several additions touch the same file.
     */
    public function pending(string $path): ?PlanEntry
    {
        $found = null;
        foreach ($this->entries as $entry) {
            if ($entry->path === $path && $entry->writes()) {
                $found = $entry;
            }
        }

        return $found;
    }

    /**
     * Replaces the pending content of a file several additions edit in turn.
     */
    public function replace(PlanEntry $old, PlanEntry $new): void
    {
        foreach ($this->entries as $index => $entry) {
            if ($entry === $old) {
                $this->entries[$index] = $new;

                return;
            }
        }

        $this->entries[] = $new;
    }

    public function writesAnything(): bool
    {
        return array_any($this->entries, static fn (PlanEntry $entry): bool => $entry->writes());
    }
}
