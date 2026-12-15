<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Jul6Art\CoreBundle\Factory\Interfaces\FactoryInterface') ?>

/**
 * Creates <?= $entity->short ?>: a controller never writes `new <?= $entity->short ?>()`.
 */
final class <?= $class_name ?> implements FactoryInterface
{
    #[\Override]
    public static function create(mixed ...$args): <?= $entity->short ?><?= "\n" ?>
    {
        return new <?= $entity->short ?>();
    }
}
