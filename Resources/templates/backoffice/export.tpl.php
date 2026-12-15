<?php
$columns = array_values(array_filter($entity->listFields(), static fn ($field): bool => 'relation' !== $field->kind && null !== $entity->getter($field)));
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('repository')) ?>

/**
 * The CSV export of <?= $entity->plural ?>, streamed: `rows()` is a generator, so the response writes
 * its first byte before the last row is read.
 */
final readonly class <?= $class_name ?><?= "\n" ?>
{
    public const array HEADER = [<?= implode(', ', array_map(static fn ($field): string => "'".$field->name."'", $columns)) ?>];

    public function __construct(private <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository)
    {
    }

    /**
     * @return \Generator<int, list<string|int|float|bool|null>>
     */
    public function rows(): \Generator
    {
        foreach ($this-><?= $entity->var ?>Repository->createQueryBuilder('row')->getQuery()->toIterable() as $<?= $entity->var ?>) {
            if (!$<?= $entity->var ?> instanceof <?= $entity->short ?>) {
                continue;
            }

            yield [
<?php foreach ($columns as $field):
    $get = '$'.$entity->var.'->'.$entity->getter($field).'()';
    $arrow = $field->nullable ? '?->' : '->';
    $cell = match ($field->kind) {
        'date' => $get.$arrow."format('Y-m-d')",
        'datetime', 'time' => $get.$arrow.'format(\DATE_ATOM)',
        'enum' => $get.$arrow.'value',
        default => $get,
    };
?>
                <?= $cell ?>,
<?php endforeach; ?>
            ];
        }
    }
}
