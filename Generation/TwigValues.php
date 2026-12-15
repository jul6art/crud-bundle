<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Model\FieldModel;
use Jul6Art\CrudBundle\Model\Naming;

/**
 * How a field reads on a screen, as a Twig expression — `$display` in a template: a date as a date,
 * a boolean as yes or no, an enum and a relation by their labels, an amount in cents as money.
 * One place, so that a list and a record page never disagree on how a value looks.
 */
final readonly class TwigValues
{
    public function __construct(private Naming $naming = new Naming())
    {
    }

    /**
     * @param string $row    the Twig variable holding the row (`contact`)
     * @param string $domain the translation domain of the entity
     */
    public function value(FieldModel $field, string $row, string $domain): string
    {
        $path = $row.'.'.$field->name;
        $snake = $this->naming->asSnakeCase($field->name);

        return match ($field->kind) {
            'date' => $path.' ? '.$path."|date('d/m/Y') : null",
            'datetime' => $path.' ? '.$path."|date('d/m/Y H:i') : null",
            'time' => $path.' ? '.$path."|date('H:i') : null",
            'boolean' => '('.$path." ? '".$domain.".choice.yes' : '".$domain.".choice.no')|trans",
            'enum' => $path." ? ('".$domain.'.enum.'.$snake.".' ~ ".$path.'.value)|trans : null',
            'money' => $path.' is not null ? ('.$path." / 100)|format_money('EUR') : null",
            'relation' => $path.' ? '.$path.'.'.$field->targetDisplay().' : null',
            'collection' => $path.'|map(item => item.'.$field->targetDisplay().")|join(', ')",
            'json' => $path.'|json_encode',
            default => $path,
        };
    }

    /**
     * The fields a record page shows: all but the identifier, the tenant, the deletion date and what
     * cannot be read (an encrypted value, an identifier of another kind).
     *
     * @param list<FieldModel> $fields
     *
     * @return list<FieldModel>
     */
    public function shown(array $fields, string $identifier): array
    {
        return array_values(array_filter($fields, static fn (FieldModel $field): bool => $field->name !== $identifier
            && !$field->tenant
            && 'deletedAt' !== $field->name
            && !\in_array($field->kind, ['other', 'uuid'], true)));
    }
}
