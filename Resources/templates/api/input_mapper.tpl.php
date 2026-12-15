<?php
$fields = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field) && !$field->isCollection));
$relations = array_values(array_filter($fields, static fn ($field): bool => $field->isRelation()));
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('input'), [] !== $relations ? 'Doctrine\Persistence\ManagerRegistry' : null, [] !== $relations ? 'Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException' : null, ...array_map(static fn ($field): string => (string) $field->target, $relations)) ?>

/**
 * Writes a validated input onto a <?= $entity->short ?>. A required field is set once the input says
 * it is there (the constraints already refused it otherwise); an optional one is set as sent, null
 * included. A relation names its row by identifier: an unknown one is a 422, never a 500.
 */
final readonly class <?= $class_name ?><?= "\n" ?>
{
<?php if ([] !== $relations): ?>
    public function __construct(private ManagerRegistry $doctrine)
    {
    }

<?php endif; ?>
    public function apply(<?= $classes->short('input') ?> $input, <?= $entity->short ?> $<?= $entity->var ?>): void
    {
<?php foreach ($fields as $field):
    $setter = $entity->setter($field);
    $required = $field->isRequired() || 'boolean' === $field->kind;
    if ($field->isRelation()):
?>
        $<?= $field->name ?> = null === $input-><?= $field->name ?> ? null : $this->doctrine->getRepository(<?= $field->targetShort() ?>::class)->find($input-><?= $field->name ?>);
        if (null !== $input-><?= $field->name ?> && null === $<?= $field->name ?>) {
            throw new UnprocessableEntityHttpException('<?= $field->name ?>: no such row.');
        }
<?php if ($required): ?>
        if (null !== $<?= $field->name ?>) {
            $<?= $entity->var ?>-><?= $setter ?>($<?= $field->name ?>);
        }
<?php else: ?>
        $<?= $entity->var ?>-><?= $setter ?>($<?= $field->name ?>);
<?php endif; ?>
<?php elseif ($required): ?>
        if (null !== $input-><?= $field->name ?>) {
            $<?= $entity->var ?>-><?= $setter ?>($input-><?= $field->name ?>);
        }
<?php else: ?>
        $<?= $entity->var ?>-><?= $setter ?>($input-><?= $field->name ?>);
<?php endif; ?>
<?php endforeach; ?>
    }
}
