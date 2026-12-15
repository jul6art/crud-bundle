<?php
$fields = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field) && !$field->isCollection));
$used = ['Symfony\Component\Validator\Constraints as Assert'];
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(...array_map(static fn ($field): string => (string) $field->enum, array_filter($fields, static fn ($field): bool => null !== $field->enum))) ?>

use Symfony\Component\Validator\Constraints as Assert;

/**
 * What a client may send to create or replace a <?= $entity->short ?>: read by
 * #[MapRequestPayload], refused with a 422 naming each field before anything is written. A
 * relation travels as the identifier of its row.
 */
final class <?= $class_name ?><?= "\n" ?>
{
<?php foreach ($fields as $field):
    $type = match (true) {
        $field->isRelation() => '?int',
        'enum' === $field->kind => '?'.$field->targetShort(),
        default => '?'.ltrim($field->phpType, '?'),
    };
    $required = $field->isRequired() && 'boolean' !== $field->kind;
?>
<?php if ($required && $field->isText()): ?>
    #[Assert\NotBlank]
<?php elseif ($required): ?>
    #[Assert\NotNull]
<?php endif; ?>
<?php if ('email' === $field->kind): ?>
    #[Assert\Email]
<?php endif; ?>
<?php if (null !== $field->length && $field->isText()): ?>
    #[Assert\Length(max: <?= $field->length ?>)]
<?php endif; ?>
    public <?= $type ?> $<?= $field->name ?> = null;

<?php endforeach; ?>
}
