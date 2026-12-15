// In configureMenuItems(), under the attribute that opens the list:
yield MenuItem::linkTo(<?= $classes->short('crud_controller') ?>::class, t('<?= $entity->snake ?>.nav.list', [], '<?= $entity->snake ?>'), 'fa fa-folder')
    ->setPermission(<?= $classes->short('voter') ?>::LIST);
// with: use <?= $classes->fqcn('crud_controller') ?>; use <?= $classes->fqcn('voter') ?>; use function Symfony\Component\Translation\t;
