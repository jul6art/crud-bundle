<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('event'), 'Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener', 'Doctrine\ORM\Events', 'Symfony\Contracts\EventDispatcher\EventDispatcherInterface') ?>

/**
 * Turns Doctrine's life cycle of <?= $entity->short ?> into its business events, whatever wrote the
 * row: a screen, the API, a command.
 *
 * Registered by its attributes: nothing to declare on the entity. ⚠️ A DQL or SQL update in bulk
 * never reaches it — it does not go through the unit of work.
 */
#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: <?= $entity->short ?>::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: <?= $entity->short ?>::class)]
#[AsEntityListener(event: Events::postRemove, method: 'postRemove', entity: <?= $entity->short ?>::class)]
final readonly class <?= $class_name ?><?= "\n" ?>
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    public function postPersist(<?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $this->dispatcher->dispatch(new <?= $classes->short('event') ?>($<?= $entity->var ?>), <?= $classes->short('event') ?>::CREATED);
    }

    public function postUpdate(<?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $this->dispatcher->dispatch(new <?= $classes->short('event') ?>($<?= $entity->var ?>), <?= $classes->short('event') ?>::EDITED);
    }

    public function postRemove(<?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $this->dispatcher->dispatch(new <?= $classes->short('event') ?>($<?= $entity->var ?>), <?= $classes->short('event') ?>::DELETED);
    }
}
