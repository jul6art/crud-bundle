<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($root.'\\Security\\PermissionCodes', 'Jul6Art\AdminBundle\Navigation\NavigationProviderInterface', 'Jul6Art\AdminBundle\Navigation\NavItem', 'Jul6Art\AdminBundle\Navigation\NavSection') ?>

/**
 * The menu entry of <?= $entity->plural ?>: one provider per module, so that a module removed takes its
 * menu with it. The guard sits next to the link, never repeated in a template: a visible link
 * answering 403 is the drift this prevents.
 */
final class <?= $class_name ?> implements NavigationProviderInterface
{
    #[\Override]
    public function sections(): iterable
    {
        yield new NavSection('admin.<?= $entity->snake ?>', '<?= $entity->snake ?>.nav.section', 'fa-solid fa-folder', [
            new NavItem('<?= $route['name'] ?>_index', '<?= $entity->snake ?>.nav.list', 'fa-solid fa-list', '<?= $entity->snake ?>', permission: PermissionCodes::<?= $entity->upper ?>_READ),
        ], '<?= $entity->snake ?>', priority: 50);
    }
}
