<?php $path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralKebab; echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('voter'), 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Symfony\Component\HttpFoundation\JsonResponse', 'Symfony\Component\Routing\Attribute\Route') ?>

/**
 * GET <?= $path ?>/{id}: one <?= $entity->short ?>.
 */
final class <?= $class_name ?> extends AbstractController
{
    #[Route('<?= $path ?>/{id}', name: 'api_<?= $entity->snake ?>_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function __invoke(<?= $entity->short ?> $<?= $entity->var ?>): JsonResponse
    {
        $this->denyAccessUnlessGranted(<?= $classes->short('voter') ?>::VIEW, $<?= $entity->var ?>);

        return $this->json($<?= $entity->var ?>, context: ['groups' => ['<?= $entity->snake ?>:read']]);
    }
}
