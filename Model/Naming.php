<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Model;

use Symfony\Component\String\Inflector\EnglishInflector;

use function Symfony\Component\String\u;

/**
 * The naming helpers a template receives as `$str`: one place that turns `DealStage` into
 * `dealStage`, `deal_stage`, `deal-stage`, `DEAL_STAGE` or `DealStages`, so that a route, a
 * translation domain and a permission code of one entity always agree.
 */
final readonly class Naming
{
    private EnglishInflector $inflector;

    public function __construct()
    {
        $this->inflector = new EnglishInflector();
    }

    public function asClassName(string $value): string
    {
        return u($value)->camel()->title()->toString();
    }

    public function asCamelCase(string $value): string
    {
        return u($value)->camel()->toString();
    }

    public function asSnakeCase(string $value): string
    {
        return u($value)->snake()->toString();
    }

    public function asKebabCase(string $value): string
    {
        return str_replace('_', '-', $this->asSnakeCase($value));
    }

    public function asConstant(string $value): string
    {
        return strtoupper($this->asSnakeCase($value));
    }

    /**
     * The plural of the last word only: `DealStage` gives `DealStages`, `Company` gives `Companies`.
     */
    public function pluralize(string $value): string
    {
        $words = preg_split('/(?=[A-Z])|_|-/', $value, -1, \PREG_SPLIT_NO_EMPTY) ?: [$value];
        $last = array_pop($words);
        $plural = $this->inflector->pluralize($last)[0] ?? $last.'s';

        // The inflector lowers a word it has to rebuild; give the word its case back.
        if (ctype_upper($last[0])) {
            $plural = ucfirst($plural);
        }

        return substr($value, 0, \strlen($value) - \strlen($last)).$plural;
    }

    public function singularize(string $value): string
    {
        $words = preg_split('/(?=[A-Z])|_|-/', $value, -1, \PREG_SPLIT_NO_EMPTY) ?: [$value];
        $last = array_pop($words);
        $singular = $this->inflector->singularize($last)[0] ?? $last;

        if (ctype_upper($last[0])) {
            $singular = ucfirst($singular);
        }

        return substr($value, 0, \strlen($value) - \strlen($last)).$singular;
    }

    /**
     * A label a person reads, from a property name: `createdAt` gives `Created at`.
     */
    public function asHumanWords(string $value): string
    {
        return ucfirst(strtolower(str_replace('_', ' ', $this->asSnakeCase($value))));
    }
}
