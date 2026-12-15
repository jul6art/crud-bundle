<?php
$readable = array_values(array_filter($entity->fields, static fn ($field): bool => !\in_array($field->kind, ['other'], true) && !$field->tenant && ('relation' !== $field->kind || $field->isTargetResource()) && ('collection' !== $field->kind || $field->isTargetResource())));
$writable = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field) && (!$field->isRelation() || $field->isTargetResource())));
$writableNames = array_map(static fn ($field): string => $field->name, $writable);
?>
# What a reader of <?= $entity->short ?> gets (`<?= $entity->snake ?>:read`) and what a writer may send
# (`<?= $entity->snake ?>:write`). Explicit groups, never the entity bare: a field missing here does not
# leave, a secret is never added. A relation travels as the IRI of its resource.
<?= $entity->class ?>:
    attributes:
<?php foreach ($readable as $field): ?>
        <?= $field->name ?>:
            groups: [<?= implode(', ', array_map(static fn (string $group): string => "'".$group."'", \in_array($field->name, $writableNames, true) ? [$entity->snake.':read', $entity->snake.':write'] : [$entity->snake.':read'])) ?>]
<?php endforeach; ?>
