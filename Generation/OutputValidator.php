<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use PhpParser\Error;
use PhpParser\ParserFactory;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Twig\Environment;
use Twig\Error\SyntaxError;
use Twig\Source;

/**
 * Reads back what a template rendered, before anything is written.
 *
 * PHP through php-parser, Twig through the application's own environment (its functions and
 * filters are the ones the template calls), YAML through the Yaml component, JSON through
 * `json_decode`. A template that renders something none of them accepts stops the whole run: no
 * file is half-generated.
 */
final readonly class OutputValidator
{
    public function __construct(private ?Environment $twig = null)
    {
    }

    /**
     * @return string|null the error, null when the content reads
     */
    public function validate(string $path, string $content): ?string
    {
        return match (true) {
            str_ends_with($path, '.php') => $this->php($content),
            str_ends_with($path, '.twig') => $this->twig($path, $content),
            str_ends_with($path, '.yaml'), str_ends_with($path, '.yml') => $this->yaml($content),
            str_ends_with($path, '.json') => $this->json($content),
            default => null,
        };
    }

    public function php(string $content): ?string
    {
        try {
            new ParserFactory()->createForNewestSupportedVersion()->parse($content);
        } catch (Error $error) {
            return $error->getMessage();
        }

        return null;
    }

    private function twig(string $path, string $content): ?string
    {
        if (!$this->twig instanceof Environment) {
            return null;
        }

        try {
            $this->twig->parse($this->twig->tokenize(new Source($content, $path)));
        } catch (SyntaxError $error) {
            return \sprintf('%s (line %d)', $error->getRawMessage(), $error->getTemplateLine());
        }

        return null;
    }

    private function yaml(string $content): ?string
    {
        try {
            Yaml::parse($content);
        } catch (ParseException $exception) {
            return $exception->getMessage();
        }

        return null;
    }

    private function json(string $content): ?string
    {
        try {
            json_decode($content, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return $exception->getMessage();
        }

        return null;
    }
}
