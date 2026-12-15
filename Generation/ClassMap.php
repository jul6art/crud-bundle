<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * The class each brick produces, wherever the layout puts it — `$classes` in a template.
 *
 * A manager template names the repository through `$classes->short('repository')`, never by
 * writing `{Entity}Repository`: when a project moves the repository, the manager follows.
 *
 * `entity` is always there. `repository` is the one the mapping declares when it declares one,
 * since that is the class Doctrine will hand out, generated or not.
 */
final readonly class ClassMap
{
    /**
     * @param array<string, class-string> $classes brick name => class
     */
    public function __construct(private array $classes)
    {
    }

    public function has(string $brick): bool
    {
        return isset($this->classes[$brick]);
    }

    /**
     * @return class-string
     */
    public function fqcn(string $brick): string
    {
        return $this->classes[$brick] ?? throw new CrudException(\sprintf('No class for the brick "%s": it is switched off, or writes no PHP class. A template naming it should require it.', $brick));
    }

    public function short(string $brick): string
    {
        $class = $this->fqcn($brick);

        return substr($class, (int) strrpos('\\'.$class, '\\'));
    }

    public function namespace(string $brick): string
    {
        $class = $this->fqcn($brick);
        $position = strrpos($class, '\\');

        return false === $position ? '' : substr($class, 0, $position);
    }

    /**
     * @return array<string, class-string>
     */
    public function all(): array
    {
        return $this->classes;
    }
}
