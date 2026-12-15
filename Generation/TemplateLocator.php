<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * Finds a template: the project's templates directory first, the bundle's second.
 *
 * That order is the whole override mechanism. A project that wants another manager drops
 * `crud/templates/common/manager.tpl.php`; nothing else changes, and `jul6art:crud:debug` says
 * which of the two is used.
 */
final readonly class TemplateLocator
{
    public function __construct(
        private string $projectTemplatesDir,
        private string $bundleTemplatesDir,
    ) {
    }

    public function locate(string $template): string
    {
        foreach ([$this->projectTemplatesDir, $this->bundleTemplatesDir] as $directory) {
            $path = $directory.'/'.ltrim($template, '/');
            if (is_file($path)) {
                return $path;
            }
        }

        throw new CrudException(\sprintf('The template "%s" exists neither in %s nor in the bundle.', $template, $this->projectTemplatesDir));
    }

    /**
     * `project` or `bundle`: where {@see locate()} finds the template.
     */
    public function source(string $template): string
    {
        return is_file($this->projectTemplatesDir.'/'.ltrim($template, '/')) ? 'project' : 'bundle';
    }

    public function bundlePath(string $template): string
    {
        $path = $this->bundleTemplatesDir.'/'.ltrim($template, '/');

        if (!is_file($path)) {
            throw new CrudException(\sprintf('The bundle has no template "%s".', $template));
        }

        return $path;
    }

    public function projectPath(string $template): string
    {
        return $this->projectTemplatesDir.'/'.ltrim($template, '/');
    }
}
