<?php
$listed = array_values(array_filter($entity->listFields(), static fn ($field): bool => 'relation' !== $field->kind || $field->isTargetResource()));
$domain = $entity->snake;
$priority = 1;
$enums = array_values(array_filter($entity->choiceFields(), static fn ($field): bool => 'enum' === $field->kind));
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($codes['fqcn'], 'Jul6Art\AclBundle\Contract\AclUserInterface', 'Jul6Art\AclBundle\Security\PermissionDecisionService', 'Jul6Art\DatatableBundle\DataTable\AbstractDataTableConfigProvider', 'Symfony\Contracts\Translation\TranslatorInterface', ...array_map(static fn ($field): string => (string) $field->enum, $enums)) ?>

/**
 * What the <?= $entity->short ?> table shows, filters and offers.
 *
 * The helpers rather than literal arrays: every label goes through the translator, the only guard
 * against a header shown as a raw key.
 */
final class <?= $class_name ?> extends AbstractDataTableConfigProvider
{
    public function __construct(
        TranslatorInterface $translator,
        private readonly PermissionDecisionService $permissions,
    ) {
        parent::__construct($translator);
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[\Override]
    public function getColumns(): array
    {
        return [
<?php foreach ($listed as $field):
    $key = $field->name === $entity->identifier ? "'datatable.col.id', 'datatable'" : "'".$domain.'.field.'.$str->asSnakeCase($field->name)."', '".$domain."'";
    $render = match (true) {
        $field->name === $entity->display() && $field->name !== $entity->identifier => 'nameLink',
        'datetime' === $field->kind => 'date',
        'date' === $field->kind => 'dateOnly',
        'boolean' === $field->kind => 'booleanBadge',
        'relation' === $field->kind => 'iri',
        default => null,
    };
    $extra = match ($render) {
        'nameLink' => "['linkPrefix' => '".$route['path']."']",
        default => null,
    };
    $level = $field->name === $entity->identifier ? 10 : min(9, $priority++);
    $helper = $field->isSortable() ? 'column' : 'readOnlyColumn';
    $arguments = [$key];
    if (null !== $render) {
        $arguments[] = "render: '".$render."'";
    }
    $arguments[] = 'responsivePriority: '.$level;
    if (null !== $extra) {
        $arguments[] = 'extra: '.$extra;
    }
?>
            $this-><?= $helper ?>('<?= $field->name ?>', <?= implode(', ', $arguments) ?>),
<?php endforeach; ?>
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[\Override]
    public function getFilters(): array
    {
        return [
<?php foreach ($entity->choiceFields() as $field): ?>
<?php if ('boolean' === $field->kind): ?>
            $this->staticFilter('<?= $field->name ?>', '<?= $field->name ?>', '<?= $domain ?>.field.<?= $str->asSnakeCase($field->name) ?>', [
                ['value' => 'true', 'label' => $this->t('<?= $domain ?>.choice.yes', '<?= $domain ?>')],
                ['value' => 'false', 'label' => $this->t('<?= $domain ?>.choice.no', '<?= $domain ?>')],
            ], '<?= $domain ?>'),
<?php else: ?>
            $this->staticFilter('<?= $field->name ?>', '<?= $field->name ?>', '<?= $domain ?>.field.<?= $str->asSnakeCase($field->name) ?>', array_map(
                fn (<?= $field->targetShort() ?> $case): array => ['value' => $case->value, 'label' => $this->t('<?= $domain ?>.enum.<?= $str->asSnakeCase($field->name) ?>.'.$case->value, '<?= $domain ?>')],
                <?= $field->targetShort() ?>::cases(),
            ), '<?= $domain ?>'),
<?php endif; ?>
<?php endforeach; ?>
<?php foreach ($entity->dateFields() as $field): ?>
            $this->dateRangeFilter('<?= $field->name ?>', '<?= $field->name ?>', '<?= $domain ?>.field.<?= $str->asSnakeCase($field->name) ?>', '<?= $domain ?>'<?= 'datetime' === $field->kind ? ", granularity: 'datetime'" : '' ?>),
<?php endforeach; ?>
        ];
    }

    /**
     * The row actions, guarded on the SERVER: an action missing here is not drawn. The route guards
     * itself again — drawing conditionally is ergonomics, not security.
     *
     * @return list<array<string, mixed>>
     */
    public function getActions(AclUserInterface $actor): array
    {
        $actions = [];

        if ($this->permissions->isGranted($actor, <?= $codes['short'] ?>::<?= $entity->upper ?>_READ)) {
            $actions[] = $this->linkAction('show', '<?= $route['path'] ?>/{id}', 'eye', 'action.show');
        }

        if ($this->permissions->isGranted($actor, <?= $codes['short'] ?>::<?= $entity->upper ?>_UPDATE)) {
            $actions[] = $this->linkAction('edit', '<?= $route['path'] ?>/{id}/edit', 'pencil', 'action.edit');
        }

        if ($this->permissions->isGranted($actor, <?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE)) {
            $actions[] = $this->bulkDeleteAction('<?= $route['path'] ?>/{id}/delete', '<?= $route['path'] ?>/bulk-delete');
        }

        return $actions;
    }
}
