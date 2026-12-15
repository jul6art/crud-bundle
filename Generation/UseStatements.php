<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

/**
 * The `use` lines of one rendered file — `$uses` in a template.
 *
 * `$uses->of(A::class, B::class)` prints them sorted, once each, leaving out what lives in the
 * file's own namespace and global classes (PHP finds `\DateTimeImmutable` without a `use`, and the
 * house style writes it with its backslash). Called once, where the `use` block goes.
 */
final readonly class UseStatements
{
    public function __construct(private string $namespace)
    {
    }

    public function of(?string ...$classes): string
    {
        $lines = [];

        foreach ($classes as $class) {
            if (null === $class || '' === $class) {
                continue;
            }

            $class = ltrim($class, '\\');
            $position = strrpos($class, '\\');

            if (false === $position || substr($class, 0, $position) === $this->namespace) {
                continue;
            }

            $lines[$class] = 'use '.$class.';';
        }

        ksort($lines, \SORT_STRING | \SORT_FLAG_CASE);

        return implode("\n", $lines);
    }
}
