<?php
$d = $entity->snake;
$fieldClass = static fn (string $short): string => 'EasyCorp\\Bundle\\EasyAdminBundle\\Field\\'.$short;
$fields = [];
$used = [];
foreach ($entity->fields as $field) {
    if ($field->tenant || \in_array($field->kind, ['other', 'uuid', 'json'], true) || 'deletedAt' === $field->name) {
        continue;
    }
    $label = "t('".$d.'.field.'.$str->asSnakeCase($field->name)."', [], '".$d."')";
    $chain = '';
    $type = match ($field->kind) {
        'email' => 'EmailField',
        'url' => 'UrlField',
        'phone' => 'TelephoneField',
        'text' => 'TextareaField',
        'integer' => 'IntegerField',
        'money' => 'MoneyField',
        'decimal', 'float' => 'NumberField',
        'boolean' => 'BooleanField',
        'date' => 'DateField',
        'datetime' => 'DateTimeField',
        'time' => 'TimeField',
        'enum' => 'ChoiceField',
        'relation', 'collection' => 'AssociationField',
        default => 'TextField',
    };
    if ('MoneyField' === $type) {
        $chain .= "->setCurrency('EUR')->setStoredAsCents()";
    }
    if ('BooleanField' === $type) {
        $chain .= '->renderAsSwitch(false)';
    }
    if ('ChoiceField' === $type) {
        $chain .= '->setChoices('.$field->targetShort().'::cases())';
        $used[] = (string) $field->enum;
    }
    if ('AssociationField' === $type) {
        // EasyAdmin would cast the row to a string: say which property names it.
        $getter = 'get'.ucfirst($field->targetDisplay());
        $chain .= "->setFormTypeOption('choice_label', '".$field->targetDisplay()."')";
        $chain .= $field->isCollection
            ? "->formatValue(static fn (iterable \$value): string => implode(', ', array_map(static fn (".$field->targetShort().' $item): string => (string) $item->'.$getter.'(), [...$value])))'
            : '->formatValue(static fn (?'.$field->targetShort().' $value): ?string => null === $value ? null : (string) $value->'.$getter.'())';
        $used[] = (string) $field->target;
    }
    if ($field->name === $entity->identifier) {
        $chain .= '->onlyOnDetail()';
    } elseif ($field->generated || !$field->owning) {
        $chain .= '->hideOnForm()';
    } elseif ('text' === $field->kind || $field->isCollection) {
        $chain .= '->hideOnIndex()';
    }
    $used[] = $fieldClass($type);
    $fields[] = $type."::new('".$field->name."', ".$label.')'.$chain;
}
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    $entity->class,
    $classes->fqcn('voter'),
    'EasyCorp\Bundle\EasyAdminBundle\Config\Action',
    'EasyCorp\Bundle\EasyAdminBundle\Config\Actions',
    'EasyCorp\Bundle\EasyAdminBundle\Config\Crud',
    'EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController',
    $entity->isSoftDeletable() ? 'Doctrine\ORM\EntityManagerInterface' : null,
    ...$used,
) ?>

use function Symfony\Component\Translation\t;

/**
 * The CRUD of <?= $entity->short ?>.
 *
 * Its routes are EasyAdmin's, with no #[Route] to decorate: each action names its attribute of
 * <?= $classes->short('voter') ?> through setPermission(), and the record itself through
 * setEntityPermission(). EasyAdmin checks the attribute on entering the page and hides the button
 * otherwise.
 *
 * @extends AbstractCrudController<<?= $entity->short ?>>
 */
final class <?= $class_name ?> extends AbstractCrudController
{
    #[\Override]
    public static function getEntityFqcn(): string
    {
        return <?= $entity->short ?>::class;
    }

    #[\Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular(t('<?= $d ?>.new.title', [], '<?= $d ?>'))
            ->setEntityLabelInPlural(t('<?= $d ?>.list.title', [], '<?= $d ?>'))
            ->setDefaultSort(['<?= $entity->identifier ?>' => 'DESC'])
            ->setPaginatorPageSize(30)
            ->setEntityPermission(<?= $classes->short('voter') ?>::VIEW);
    }

    #[\Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->setPermission(Action::INDEX, <?= $classes->short('voter') ?>::LIST)
            ->setPermission(Action::NEW, <?= $classes->short('voter') ?>::CREATE)
            ->setPermission(Action::DETAIL, <?= $classes->short('voter') ?>::VIEW)
            ->setPermission(Action::EDIT, <?= $classes->short('voter') ?>::EDIT)
            ->setPermission(Action::DELETE, <?= $classes->short('voter') ?>::DELETE);
    }

    #[\Override]
    public function configureFields(string $pageName): iterable
    {
<?php foreach ($fields as $line): ?>
        yield <?= $line ?>;
<?php endforeach; ?>
    }
<?php if ($entity->isSoftDeletable()): ?>

    /**
     * A soft deletion: the row stays, `deletedAt` is set.
     */
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        // `$entityInstance` is a <?= $entity->short ?>: the class is generic over its entity.
        $entityInstance->softDelete();
        $entityManager->flush();
    }
<?php endif; ?>
}
