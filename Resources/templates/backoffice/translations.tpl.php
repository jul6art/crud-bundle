<?php
$human = strtolower($str->asHumanWords($entity->short));
$plural = $str->asHumanWords($entity->pluralShort);
$fr = 'fr' === substr((string) $locale, 0, 2);
$q = static fn (string $text): string => "'".str_replace("'", "''", $text)."'";
$words = $fr ? [
    'list' => ['title' => $plural, 'subtitle' => 'Tous les enregistrements', 'create' => 'Ajouter', 'export' => 'Exporter', 'empty' => 'Aucun enregistrement.', 'previous' => 'Précédents', 'next' => 'Suivants'],
    'new' => 'Création', 'edit' => 'Modification', 'info' => 'Informations', 'main' => 'Informations',
    'delete' => 'Supprimer cet enregistrement ?', 'yes' => 'Oui', 'no' => 'Non', 'back' => 'Retour à la liste', 'actions' => 'Actions',
    'action' => ['show' => 'Voir', 'edit' => 'Modifier', 'delete' => 'Supprimer', 'save' => 'Enregistrer', 'cancel' => 'Annuler'],
] : [
    'list' => ['title' => $plural, 'subtitle' => 'Every record', 'create' => 'Add', 'export' => 'Export', 'empty' => 'Nothing yet.', 'previous' => 'Previous', 'next' => 'Next'],
    'new' => 'New '.$human, 'edit' => 'Edit '.$human, 'info' => 'Details', 'main' => 'Details',
    'delete' => 'Delete this '.$human.'?', 'yes' => 'Yes', 'no' => 'No', 'back' => 'Back to the list', 'actions' => 'Actions',
    'action' => ['show' => 'Show', 'edit' => 'Edit', 'delete' => 'Delete', 'save' => 'Save', 'cancel' => 'Cancel'],
];
$enums = array_filter($entity->fields, static fn ($field): bool => 'enum' === $field->kind && null !== $field->enum && enum_exists($field->enum));
?>
# The words of the <?= $entity->short ?> screens (<?= $locale ?>). The field labels are drawn from the property
# names: give them the words a person reads.
<?= $entity->snake ?>:
    nav:
        section: <?= $q($plural) ?><?= "\n" ?>
        list: <?= $q($plural) ?><?= "\n" ?>
    list:
<?php foreach ($words['list'] as $key => $text): ?>
        <?= $key ?>: <?= $q($text) ?><?= "\n" ?>
<?php endforeach; ?>
    new:
        title: <?= $q($words['new']) ?><?= "\n" ?>
    edit:
        title: <?= $q($words['edit']) ?><?= "\n" ?>
    show:
        info_title: <?= $q($words['info']) ?><?= "\n" ?>
        back: <?= $q($words['back']) ?><?= "\n" ?>
        actions: <?= $q($words['actions']) ?><?= "\n" ?>
    section:
        main: <?= $q($words['main']) ?><?= "\n" ?>
    confirm:
        delete: <?= $q($words['delete']) ?><?= "\n" ?>
    action:
<?php foreach ($words['action'] as $key => $text): ?>
        <?= $key ?>: <?= $q($text) ?><?= "\n" ?>
<?php endforeach; ?>
    choice:
        'yes': <?= $q($words['yes']) ?><?= "\n" ?>
        'no': <?= $q($words['no']) ?><?= "\n" ?>
    field:
<?php foreach ($entity->fields as $field): ?>
        <?= $str->asSnakeCase($field->name) ?>: <?= $q($str->asHumanWords($field->name)) ?><?= "\n" ?>
<?php endforeach; ?>
<?php if ([] !== $enums): ?>
    # Under `enum:`, never beside the keys above: a field named `action` or `list` would collide.
    enum:
<?php foreach ($enums as $field): ?>
        <?= $str->asSnakeCase($field->name) ?>:
<?php foreach (($field->enum)::cases() as $case): ?>
            <?= $q((string) ($case->value ?? $case->name)) ?>: <?= $q($str->asHumanWords((string) ($case->value ?? $case->name))) ?><?= "\n" ?>
<?php endforeach; ?>
<?php endforeach; ?>
<?php endif; ?>
