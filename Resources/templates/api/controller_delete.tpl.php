<?php
$path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralKebab;
$unique = array_values(array_filter($entity->uniqueFields(), static fn ($field): bool => \in_array($field->kind, ['string', 'email', 'url', 'phone'], true) && null !== $entity->getter($field) && null !== $entity->setter($field)));
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('repository'), $classes->fqcn('voter'), $entity->isSoftDeletable() && [] !== $unique ? 'Jul6Art\CoreBundle\Util\Strings' : null, 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Symfony\Component\HttpFoundation\Response', 'Symfony\Component\Routing\Attribute\Route') ?>

/**
 * DELETE <?= $path ?>/{id}: 204<?= $entity->isSoftDeletable() ? ', a soft deletion' : '' ?>.
 */
final class <?= $class_name ?> extends AbstractController
{
    #[Route('<?= $path ?>/{id}', name: 'api_<?= $entity->snake ?>_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function __invoke(<?= $entity->short ?> $<?= $entity->var ?>, <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository): Response
    {
        $this->denyAccessUnlessGranted(<?= $classes->short('voter') ?>::DELETE, $<?= $entity->var ?>);

<?php if ($entity->isSoftDeletable()): ?>
        $<?= $entity->var ?>->softDelete();
<?php foreach ($unique as $field): ?>
<?php if ($field->nullable): ?>
        if (null !== $<?= $entity->var ?>-><?= $entity->getter($field) ?>()) {
            $<?= $entity->var ?>-><?= $entity->setter($field) ?>(Strings::markDeleted($<?= $entity->var ?>-><?= $entity->getter($field) ?>()));
        }
<?php else: ?>
        $<?= $entity->var ?>-><?= $entity->setter($field) ?>(Strings::markDeleted($<?= $entity->var ?>-><?= $entity->getter($field) ?>()));
<?php endif; ?>
<?php endforeach; ?>
        $<?= $entity->var ?>Repository->save($<?= $entity->var ?>);
<?php else: ?>
        $<?= $entity->var ?>Repository->delete($<?= $entity->var ?>);
<?php endif; ?>

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
