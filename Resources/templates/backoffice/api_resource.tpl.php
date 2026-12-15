<?php
$listed = array_values(array_filter($entity->listFields(), static fn ($field): bool => 'relation' !== $field->kind || $field->isTargetResource()));
$sortable = array_map(static fn ($field): string => $field->name, array_filter($listed, static fn ($field): bool => $field->isSortable()));
$searchable = array_map(static fn ($field): string => $field->name, $entity->searchFields());
$booleans = array_filter($listed, static fn ($field): bool => 'boolean' === $field->kind);
$enums = array_filter($listed, static fn ($field): bool => 'enum' === $field->kind);
$dates = $entity->dateFields();
$permission = $root.'\\Security\\PermissionCodes';
$list = static fn (array $names): string => "['".implode("', '", $names)."']";
?>
<?= $uses->of(
    'ApiPlatform\Metadata\ApiResource',
    'ApiPlatform\Metadata\Get',
    'ApiPlatform\Metadata\GetCollection',
    'ApiPlatform\Metadata\QueryParameter',
    $permission,
    [] !== $sortable ? 'Jul6Art\ApiBundle\Filter\CaseInsensitiveOrderFilter' : null,
    [] !== $searchable ? 'Jul6Art\ApiBundle\Filter\OrSearchFilter' : null,
    [] !== $dates ? 'ApiPlatform\Doctrine\Orm\Filter\DateFilter' : null,
    [] !== $booleans || [] !== $enums ? 'ApiPlatform\Doctrine\Orm\Filter\ExactFilter' : null,
    [] !== $booleans ? 'Symfony\Component\TypeInfo\Type\BuiltinType' : null,
    [] !== $booleans ? 'Symfony\Component\TypeInfo\TypeIdentifier' : null,
) ?>

#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('".PermissionCodes::<?= $entity->upper ?>_READ."')"),
        new Get(security: "is_granted('".PermissionCodes::<?= $entity->upper ?>_READ."')"),
    ],
    normalizationContext: ['groups' => ['<?= $entity->snake ?>:list']],
    order: ['<?= $entity->identifier ?>' => 'DESC'],
)]
<?php if ([] !== $searchable): ?>
#[QueryParameter(key: 'search', filter: new OrSearchFilter(), properties: <?= $list($searchable) ?>)]
<?php endif; ?>
<?php if ([] !== $sortable): ?>
#[QueryParameter(key: 'order[:property]', filter: new CaseInsensitiveOrderFilter(), properties: <?= $list(array_values($sortable)) ?>)]
<?php endif; ?>
<?php foreach ($dates as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new DateFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
<?php foreach ($booleans as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new ExactFilter(), property: '<?= $field->name ?>', nativeType: new BuiltinType(TypeIdentifier::BOOL), castToNativeType: true)]
<?php endforeach; ?>
<?php foreach ($enums as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new ExactFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
