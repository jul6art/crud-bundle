<?php
$voter = $classes->fqcn('voter');
$v = $classes->short('voter');
$listed = array_values(array_filter($entity->listFields(), static fn ($field): bool => 'relation' !== $field->kind || $field->isTargetResource()));
$sortable = array_values(array_filter($listed, static fn ($field): bool => $field->isSortable()));
$searchable = $entity->searchFields();
$booleans = array_values(array_filter($listed, static fn ($field): bool => 'boolean' === $field->kind));
$enums = array_values(array_filter($listed, static fn ($field): bool => 'enum' === $field->kind));
$dates = $entity->dateFields();
?>
<?= $uses->of(
    'ApiPlatform\Metadata\ApiResource',
    'ApiPlatform\Metadata\Delete',
    'ApiPlatform\Metadata\Get',
    'ApiPlatform\Metadata\GetCollection',
    'ApiPlatform\Metadata\Patch',
    'ApiPlatform\Metadata\Post',
    [] !== $sortable || [] !== $searchable || [] !== $dates || [] !== $booleans || [] !== $enums ? 'ApiPlatform\Metadata\QueryParameter' : null,
    [] !== $sortable ? 'ApiPlatform\Doctrine\Orm\Filter\SortFilter' : null,
    [] !== $searchable ? 'ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter' : null,
    [] !== $dates ? 'ApiPlatform\Doctrine\Orm\Filter\DateFilter' : null,
    [] !== $booleans || [] !== $enums ? 'ApiPlatform\Doctrine\Orm\Filter\ExactFilter' : null,
    [] !== $booleans ? 'Symfony\Component\TypeInfo\Type\BuiltinType' : null,
    [] !== $booleans ? 'Symfony\Component\TypeInfo\TypeIdentifier' : null,
    $voter,
) ?>

#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('".<?= $v ?>::LIST."')"),
        new Get(security: "is_granted('".<?= $v ?>::VIEW."', object)"),
        new Post(security: "is_granted('".<?= $v ?>::CREATE."')", securityPostDenormalize: "is_granted('".<?= $v ?>::CREATE."', object)"),
        new Patch(security: "is_granted('".<?= $v ?>::EDIT."', object)"),
        new Delete(security: "is_granted('".<?= $v ?>::DELETE."', object)"),
    ],
    normalizationContext: ['groups' => ['<?= $entity->snake ?>:read']],
    denormalizationContext: ['groups' => ['<?= $entity->snake ?>:write']],
    order: ['<?= $entity->identifier ?>' => 'DESC'],
)]
<?php foreach ($searchable as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new PartialSearchFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
<?php foreach ($sortable as $field): ?>
#[QueryParameter(key: 'order[<?= $field->name ?>]', filter: new SortFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
<?php foreach ($dates as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new DateFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
<?php foreach ($booleans as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new ExactFilter(), property: '<?= $field->name ?>', nativeType: new BuiltinType(TypeIdentifier::BOOL), castToNativeType: true)]
<?php endforeach; ?>
<?php foreach ($enums as $field): ?>
#[QueryParameter(key: '<?= $field->name ?>', filter: new ExactFilter(), property: '<?= $field->name ?>')]
<?php endforeach; ?>
