<?php $path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralKebab; echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('repository'), $classes->fqcn('voter'), 'Doctrine\ORM\Tools\Pagination\Paginator', 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Symfony\Component\HttpFoundation\JsonResponse', 'Symfony\Component\HttpFoundation\Request', 'Symfony\Component\Routing\Attribute\Route', 'Symfony\Component\Security\Http\Attribute\IsGranted') ?>

/**
 * GET <?= $path ?>: a page of <?= $entity->plural ?>, newest first, with the total.
 */
final class <?= $class_name ?> extends AbstractController
{
    private const int PER_PAGE = 30;

    #[Route('<?= $path ?>', name: 'api_<?= $entity->snake ?>_list', methods: ['GET'])]
    #[IsGranted(<?= $classes->short('voter') ?>::LIST)]
    public function __invoke(Request $request, <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $rows = new Paginator($<?= $entity->var ?>Repository->createQueryBuilder('row')
            ->orderBy('row.<?= $entity->identifier ?>', 'DESC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE));

        return $this->json([
            'items' => iterator_to_array($rows, false),
            'total' => \count($rows),
            'page' => $page,
        ], context: ['groups' => ['<?= $entity->snake ?>:read']]);
    }
}
