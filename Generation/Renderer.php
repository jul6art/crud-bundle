<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * Renders a `.tpl.php` template, as MakerBundle does: plain PHP, the variables extracted into a
 * scope of their own.
 *
 * PHP rather than Twig, because a template writes PHP, Twig and YAML: a Twig template writing Twig
 * would escape every `{{`, a PHP template writes all three as they read.
 */
final class Renderer
{
    /**
     * @param array<string, mixed> $variables
     */
    public function render(string $template, array $variables): string
    {
        $level = ob_get_level();
        ob_start();

        try {
            (static function (string $__template, array $__variables): void {
                extract($__variables, \EXTR_SKIP);
                require $__template;
            })($template, $variables);
        } catch (\Throwable $exception) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw new CrudException(\sprintf('The template "%s" failed: %s (line %d of %s).', $template, $exception->getMessage(), $exception->getLine(), $exception->getFile()), 0, $exception);
        }

        $output = (string) ob_get_clean();

        // A template is easier to read with blank lines between its blocks than with none; the
        // file it writes is not. Two blank lines in a row are always the template's.
        $output = (string) preg_replace("/\n{3,}/", "\n\n", $output);

        return rtrim($output)."\n";
    }
}
