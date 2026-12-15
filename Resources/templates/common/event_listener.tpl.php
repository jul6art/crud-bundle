<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('event'), 'Jul6Art\CoreBundle\EventListener\AbstractEventListener', 'Psr\Log\LoggerInterface', 'Symfony\Component\EventDispatcher\Attribute\AsEventListener') ?>

/**
 * What the application does when a <?= $entity->short ?> is created, edited or deleted: it keeps a
 * trace, with the identifier only — never what the row says.
 */
#[AsEventListener(event: <?= $classes->short('event') ?>::CREATED, method: 'onCreated')]
#[AsEventListener(event: <?= $classes->short('event') ?>::EDITED, method: 'onEdited')]
#[AsEventListener(event: <?= $classes->short('event') ?>::DELETED, method: 'onDeleted')]
final class <?= $class_name ?> extends AbstractEventListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function onCreated(<?= $classes->short('event') ?> $event): void
    {
        $this->log('created', $event->get<?= $entity->short ?>());
    }

    public function onEdited(<?= $classes->short('event') ?> $event): void
    {
        $this->log('edited', $event->get<?= $entity->short ?>());
    }

    public function onDeleted(<?= $classes->short('event') ?> $event): void
    {
        $this->log('deleted', $event->get<?= $entity->short ?>());
    }

    private function log(string $action, <?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $this->logger->info('<?= $entity->short ?> {action}', [
            'action' => $action,
            'id' => $<?= $entity->var ?>->get<?= ucfirst($entity->identifier) ?>(),
            'by' => $this->getCurrentUserIdOrNull(),
        ]);
    }
}
