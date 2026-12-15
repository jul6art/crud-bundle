<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('repository'), $entity->class, 'Jul6Art\CoreBundle\Manager\AbstractManager') ?>

/**
 * What the application does with <?= $entity->short ?>: controllers and commands go through it,
 * never through the entity manager.
 *
 * ⚠️ The property is named `$<?= $entity->var ?>Repository` on purpose: `AbstractManager` finds the
 * repository by reflection, from the class name.
 *
 * @extends AbstractManager<<?= $entity->short ?>>
 */
final class <?= $class_name ?> extends AbstractManager
{
    public function __construct(
        private readonly <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository,
    ) {
    }
}
