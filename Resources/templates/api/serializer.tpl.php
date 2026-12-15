<?php
$readable = array_values(array_filter($entity->fields, static fn ($field): bool => !\in_array($field->kind, ['other', 'collection'], true) && !$field->tenant && 'deletedAt' !== $field->name));
?>
# What a reader of <?= $entity->short ?> gets (`<?= $entity->snake ?>:read`). Explicit groups, never the
# entity bare: a field missing here does not leave, a secret is never added.
<?= $entity->class ?>:
    attributes:
<?php foreach ($readable as $field): ?>
        <?= $field->name ?>:
            groups: ['<?= $entity->snake ?>:read']
<?php endforeach; ?>
<?php foreach (array_filter($readable, static fn ($field): bool => $field->isRelation()) as $field): ?>
<?= $field->target ?>:
    attributes:
        <?= $field->targetDisplay() ?>:
            groups: ['<?= $entity->snake ?>:read']
<?php if ('id' !== $field->targetDisplay()): ?>
        id:
            groups: ['<?= $entity->snake ?>:read']
<?php endif; ?>
<?php endforeach; ?>
