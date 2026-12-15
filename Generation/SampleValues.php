<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Model\FieldModel;

/**
 * Invented values for a field — `$samples` in a template — written as PHP code.
 *
 * Fixtures draw them from a seeded generator, tests use a fixed one, a form submission sends one as
 * text: three spellings of the same value, decided here once for every mode. Nothing real: e-mail
 * addresses end in `.test`, a reserved top-level domain.
 */
final readonly class SampleValues
{
    /**
     * A PHP expression for fixtures: `$random` is a `Random\Randomizer`, `$i` the row number.
     */
    public function drawn(FieldModel $field, string $label): ?string
    {
        $limit = static fn (string $code): string => null !== $field->length ? \sprintf('substr(%s, 0, %d)', $code, $field->length) : $code;

        return match ($field->kind) {
            'string' => $limit(\sprintf("sprintf('%s %%d', \$i)", addslashes($label))),
            'email' => $limit(\sprintf("sprintf('%s%%d@example.test', \$i)", strtolower((string) preg_replace('/\W/', '', $label)))),
            'url' => $limit("sprintf('https://example.test/%d', \$i)"),
            'phone' => $limit("sprintf('+33 1 00 00 %02d %02d', intdiv(\$i, 100), \$i % 100)"),
            'text' => \sprintf("sprintf('%s %%d.', \$i)", addslashes($label)),
            'integer' => '$random->getInt(0, 1000)',
            'money' => '$random->getInt(100, 1000000)',
            'decimal' => \sprintf("sprintf('%%d.%%02d', \$random->getInt(0, %d), \$random->getInt(0, 99))", $this->decimalMax($field)),
            'float' => '$random->getFloat(0, 1000)',
            'boolean' => '1 === $random->getInt(0, 1)',
            'date', 'datetime', 'time' => "Clock::now(sprintf('-%d days', \$random->getInt(0, 365)))",
            'enum' => null === $field->enum ? null : \sprintf('%s::cases()[$random->getInt(0, \count(%s::cases()) - 1)]', $field->targetShort(), $field->targetShort()),
            'json' => '[]',
            default => null,
        };
    }

    /**
     * A fixed PHP expression for a test: the same value every run.
     */
    public function fixed(FieldModel $field, string $label, int $variant = 1): ?string
    {
        $limit = static fn (string $value): string => var_export(null !== $field->length ? substr($value, 0, $field->length) : $value, true);

        return match ($field->kind) {
            'string' => $limit($label.' '.$variant),
            'email' => $limit(strtolower((string) preg_replace('/\W/', '', $label)).$variant.'@example.test'),
            'url' => $limit('https://example.test/'.$variant),
            'phone' => $limit('+33 1 00 00 00 0'.$variant),
            'text' => $limit($label.' '.$variant.'.'),
            'integer' => (string) (10 * $variant),
            'money' => (string) (1250 * $variant),
            'decimal' => var_export($variant.'.50', true),
            'float' => $variant.'.5',
            'boolean' => 'true',
            'date', 'datetime', 'time' => "Clock::now('-".$variant." days')",
            'enum' => null === $field->enum ? null : $field->targetShort().'::cases()[0]',
            'json' => '[]',
            default => null,
        };
    }

    /**
     * The text a form field is submitted with, as a PHP expression: what a person would type.
     */
    public function submitted(FieldModel $field, string $label, int $variant = 1): ?string
    {
        $limit = static fn (string $value): string => var_export(null !== $field->length ? substr($value, 0, $field->length) : $value, true);

        return match ($field->kind) {
            'string' => $limit($label.' '.$variant),
            'email' => $limit(strtolower((string) preg_replace('/\W/', '', $label)).$variant.'@example.test'),
            'url' => $limit('https://example.test/'.$variant),
            'phone' => $limit('+33 1 00 00 00 0'.$variant),
            'text' => $limit($label.' '.$variant.'.'),
            'integer' => var_export((string) (10 * $variant), true),
            'money' => var_export((string) (12.5 * $variant), true),
            'decimal' => var_export($variant.'.50', true),
            'float' => var_export($variant.'.5', true),
            'boolean' => "'1'",
            'date' => "Clock::now('-".$variant." days')->format('Y-m-d')",
            'datetime' => "Clock::now('-".$variant." days')->format('Y-m-d\\\\TH:i')",
            'time' => "'10:30'",
            'enum' => null === $field->enum ? null : $field->targetShort().'::cases()[0]->value',
            default => null,
        };
    }

    /**
     * The JSON value an API is sent, as a PHP expression.
     */
    public function json(FieldModel $field, string $label, int $variant = 1): ?string
    {
        return match ($field->kind) {
            'date' => "Clock::now('-".$variant." days')->format('Y-m-d')",
            'datetime' => "Clock::now('-".$variant." days')->format(\\DATE_ATOM)",
            'time' => "'10:30:00'",
            'boolean' => 'true',
            'integer' => (string) (10 * $variant),
            'money' => (string) (1250 * $variant),
            'float' => $variant.'.5',
            default => $this->submitted($field, $label, $variant),
        };
    }

    private function decimalMax(FieldModel $field): int
    {
        $digits = ($field->precision ?? 10) - ($field->scale ?? 2);

        return min(9999, 10 ** max(1, $digits) - 1);
    }
}
