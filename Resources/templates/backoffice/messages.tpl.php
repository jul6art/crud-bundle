<?php
$human = $str->asHumanWords($entity->short);
$fr = 'fr' === substr((string) $locale, 0, 2);
$q = static fn (string $text): string => "'".str_replace("'", "''", $text)."'";
$flash = $fr
    ? ['created' => 'L\'enregistrement a été créé.', 'updated' => 'Les modifications sont enregistrées.', 'deleted' => 'L\'enregistrement a été supprimé.']
    : ['created' => $human.' created.', 'updated' => $human.' updated.', 'deleted' => $human.' deleted.'];
?>
<?php foreach ($flash as $key => $text): ?>
<?= $entity->snake ?>.flash.<?= $key ?>: <?= $q($text) ?><?= "\n" ?>
<?php endforeach; ?>
