<?php $path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralKebab; echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('input'), $classes->fqcn('input_mapper'), $classes->fqcn('repository'), $classes->fqcn('voter'), 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Symfony\Component\HttpFoundation\JsonResponse', 'Symfony\Component\HttpFoundation\Response', 'Symfony\Component\HttpKernel\Attribute\MapRequestPayload', 'Symfony\Component\Routing\Attribute\Route', 'Symfony\Component\Security\Http\Attribute\IsGranted', 'Symfony\Component\Validator\Validator\ValidatorInterface') ?>

/**
 * POST <?= $path ?>: the body is validated twice — the input by #[MapRequestPayload], the row by
 * the entity's own constraints (a value taken already) — and answers 422 naming the field, never
 * the database's error.
 */
final class <?= $class_name ?> extends AbstractController
{
    #[Route('<?= $path ?>', name: 'api_<?= $entity->snake ?>_create', methods: ['POST'])]
    #[IsGranted(<?= $classes->short('voter') ?>::CREATE)]
    public function __invoke(
        #[MapRequestPayload] <?= $classes->short('input') ?> $input,
        <?= $classes->short('input_mapper') ?> $mapper,
        ValidatorInterface $validator,
        <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository,
    ): JsonResponse {
        $<?= $entity->var ?> = new <?= $entity->short ?>();
        $mapper->apply($input, $<?= $entity->var ?>);

        $violations = $validator->validate($<?= $entity->var ?>);
        if (\count($violations) > 0) {
            return $this->json($violations, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $<?= $entity->var ?>Repository->save($<?= $entity->var ?>);

        return $this->json($<?= $entity->var ?>, Response::HTTP_CREATED, context: ['groups' => ['<?= $entity->snake ?>:read']]);
    }
}
