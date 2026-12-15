<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('manager'), 'Symfony\Contracts\Service\Attribute\Required') ?>

/**
 * The manager of <?= $entity->short ?>, injected by setter: for the services built on the
 * core-bundle's `*AwareTrait` idiom. Anything new takes it in its constructor instead.
 */
trait <?= $class_name ?><?= "\n" ?>
{
    protected <?= $classes->short('manager') ?> $<?= $entity->var ?>Manager;

    #[Required]
    public function set<?= $classes->short('manager') ?>(<?= $classes->short('manager') ?> $<?= $entity->var ?>Manager): void
    {
        $this-><?= $entity->var ?>Manager = $<?= $entity->var ?>Manager;
    }
}
