<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Jul6Art\CoreBundle\Event\AbstractEvent') ?>

/**
 * Something happened to a <?= $entity->short ?> that the rest of the application may care about.
 */
final class <?= $class_name ?> extends AbstractEvent
{
    public const string CREATED = 'app.<?= $entity->snake ?>.created';
    public const string EDITED = 'app.<?= $entity->snake ?>.edited';
    public const string DELETED = 'app.<?= $entity->snake ?>.deleted';

    public function __construct(private readonly <?= $entity->short ?> $<?= $entity->var ?>)
    {
        parent::__construct();

        $this->addData($<?= $entity->var ?>);
    }

    public function get<?= $entity->short ?>(): <?= $entity->short ?><?= "\n" ?>
    {
        return $this-><?= $entity->var ?>;
    }
}
