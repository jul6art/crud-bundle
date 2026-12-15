<?php
$listed = array_values(array_filter($entity->listFields(), static fn ($field): bool => 'relation' !== $field->kind || $field->isTargetResource()));
$names = array_map(static fn ($field): string => $field->name, $listed);
if ($entity->isSoftDeletable() && !\in_array('deletedAt', $names, true)) {
    $names[] = 'deletedAt'; // the datatable tints a deleted row from it
}
?>
# What a row of the <?= $entity->short ?> list carries (`<?= $entity->snake ?>:list`).
#
# Declared here rather than by #[Groups] on the entity: the identifier and the timestamps come from
# core-bundle traits, which cannot carry one class's groups. A long text, a secret or a collection
# has no place in a list: add it to the record's page, not here.
<?= $entity->class ?>:
    attributes:
<?php foreach ($names as $name): ?>
        <?= $name ?>:
            groups: ['<?= $entity->snake ?>:list']
<?php endforeach; ?>
<?php if ($entity->isSoftDeletable()): ?>
        # `isDeleted()` decides which actions a row offers (delete, restore).
        deleted:
            groups: ['<?= $entity->snake ?>:list']
            serialized_name: isDeleted
<?php endif; ?>
