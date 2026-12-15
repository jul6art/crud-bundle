<?php $path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralKebab; echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('input'), $classes->fqcn('input_mapper'), $classes->fqcn('repository'), $classes->fqcn('voter'), 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Symfony\Component\HttpFoundation\JsonResponse', 'Symfony\Component\HttpFoundation\Response', 'Symfony\Component\HttpKernel\Attribute\MapRequestPayload', 'Symfony\Component\Routing\Attribute\Route', 'Symfony\Component\Validator\Validator\ValidatorInterface') ?>

/**
 * PUT <?= $path ?>/{id}: the row replaced by the body, validated as a creation is.
 */
final class <?= $class_name ?> extends AbstractController
{
    #[Route('<?= $path ?>/{id}', name: 'api_<?= $entity->snake ?>_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function __invoke(
        <?= $entity->short ?> $<?= $entity->var ?>,
        #[MapRequestPayload] <?= $classes->short('input') ?> $input,
        <?= $classes->short('input_mapper') ?> $mapper,
        ValidatorInterface $validator,
        <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(<?= $classes->short('voter') ?>::EDIT, $<?= $entity->var ?>);

        $mapper->apply($input, $<?= $entity->var ?>);

        $violations = $validator->validate($<?= $entity->var ?>);
        if (\count($violations) > 0) {
            return $this->json($violations, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $<?= $entity->var ?>Repository->save($<?= $entity->var ?>);

        return $this->json($<?= $entity->var ?>, context: ['groups' => ['<?= $entity->snake ?>:read']]);
    }
}
