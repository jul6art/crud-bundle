<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Doctrine\ORM\QueryBuilder', 'Doctrine\Persistence\ManagerRegistry', 'Jul6Art\CoreBundle\Repository\AbstractRepository') ?>

/**
 * The rows of <?= $entity->short ?>.
 *
 * @extends AbstractRepository<<?= $entity->short ?>>
 */
final class <?= $class_name ?> extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, <?= $entity->short ?>::class);
    }

    /**
     * The rows of a list, the relations it shows loaded with them: one query, not one per row.
     */
    public function listQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('<?= $entity->var[0] ?>')
<?php foreach ($entity->relations() as $index => $relation): ?>
            ->leftJoin('<?= $entity->var[0] ?>.<?= $relation->name ?>', 'r<?= $index ?>')
            ->addSelect('r<?= $index ?>')
<?php endforeach; ?>
            ->orderBy('<?= $entity->var[0] ?>.<?= $entity->identifier ?>', 'DESC');
    }
}
