<?php
$view = static fn (string $brick): string => substr($targets[$brick], \strlen('templates/'));
$repository = $entity->var.'Repository';
$v = $classes->short('voter');
$factory = $classes->has('factory');
$unique = array_values(array_filter($entity->uniqueFields(), static fn ($field): bool => \in_array($field->kind, ['string', 'email', 'url', 'phone'], true) && null !== $entity->getter($field) && null !== $entity->setter($field)));
$id = 'get'.ucfirst($entity->identifier).'()';
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    $entity->class,
    $classes->fqcn('form'),
    $classes->fqcn('repository'),
    $classes->fqcn('voter'),
    $factory ? $classes->fqcn('factory') : null,
    $entity->isSoftDeletable() && [] !== $unique ? 'Jul6Art\CoreBundle\Util\Strings' : null,
    'Doctrine\ORM\Tools\Pagination\Paginator',
    'Jul6Art\CoreBundle\Controller\AbstractController',
    'Symfony\Component\HttpFoundation\RedirectResponse',
    'Symfony\Component\HttpFoundation\Request',
    'Symfony\Component\HttpFoundation\Response',
    'Symfony\Component\Routing\Attribute\Route',
    'Symfony\Component\Security\Http\Attribute\IsGranted',
) ?>

/**
 * The screens of <?= $entity->short ?>.
 *
 * The decision is the action's, never the template's: `#[IsGranted]` where there is no subject,
 * `denyAccessUnlessGranted()` first thing where there is one — the attributes of <?= $v ?>.
 */
#[Route('<?= $route['path'] ?>', name: '<?= $route['name'] ?>_')]
final class <?= $class_name ?> extends AbstractController
{
    private const int PER_PAGE = 25;

    public function __construct(private readonly <?= $classes->short('repository') ?> $<?= $repository ?>)
    {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    #[IsGranted(<?= $v ?>::LIST)]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $rows = new Paginator($this-><?= $repository ?>->createQueryBuilder('row')
            ->orderBy('row.<?= $entity->identifier ?>', 'DESC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE));

        return $this->render('<?= $view('screen_index') ?>', [
            '<?= $entity->plural ?>' => $rows,
            'page' => $page,
            'pages' => max(1, (int) ceil(\count($rows) / self::PER_PAGE)),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    #[IsGranted(<?= $v ?>::CREATE)]
    public function new(Request $request): Response
    {
        $<?= $entity->var ?> = <?= $factory ? $classes->short('factory').'::create()' : 'new '.$entity->short.'()' ?>;
        $form = $this->createForm(<?= $classes->short('form') ?>::class, $<?= $entity->var ?>);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this-><?= $repository ?>->save($<?= $entity->var ?>);
            $this->addSuccessFlash('<?= $entity->snake ?>.flash.created');

            return $this->redirectToRoute('<?= $route['name'] ?>_show', ['id' => $<?= $entity->var ?>-><?= $id ?>]);
        }

        return $this->render('<?= $view('screen_new') ?>', ['form' => $form]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(<?= $entity->short ?> $<?= $entity->var ?>): Response
    {
        $this->denyAccessUnlessGranted(<?= $v ?>::VIEW, $<?= $entity->var ?>);

        return $this->render('<?= $view('screen_show') ?>', ['<?= $entity->var ?>' => $<?= $entity->var ?>]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, <?= $entity->short ?> $<?= $entity->var ?>): Response
    {
        $this->denyAccessUnlessGranted(<?= $v ?>::EDIT, $<?= $entity->var ?>);

        $form = $this->createForm(<?= $classes->short('form') ?>::class, $<?= $entity->var ?>);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this-><?= $repository ?>->save($<?= $entity->var ?>);
            $this->addSuccessFlash('<?= $entity->snake ?>.flash.updated');

            return $this->redirectToRoute('<?= $route['name'] ?>_show', ['id' => $<?= $entity->var ?>-><?= $id ?>]);
        }

        return $this->render('<?= $view('screen_edit') ?>', ['form' => $form, '<?= $entity->var ?>' => $<?= $entity->var ?>]);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, <?= $entity->short ?> $<?= $entity->var ?>): RedirectResponse
    {
        $this->denyAccessUnlessGranted(<?= $v ?>::DELETE, $<?= $entity->var ?>);

        if (!$this->isCsrfTokenValid('delete-<?= $entity->kebab ?>-'.$<?= $entity->var ?>-><?= $id ?>, $request->getPayload()->getString('_token'))) {
            $this->addErrorFlash('flash.csrf');

            return $this->redirectToRoute('<?= $route['name'] ?>_index');
        }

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
        $this-><?= $repository ?>->save($<?= $entity->var ?>);
<?php else: ?>
        $this-><?= $repository ?>->delete($<?= $entity->var ?>);
<?php endif; ?>
        $this->addSuccessFlash('<?= $entity->snake ?>.flash.deleted');

        return $this->redirectToRoute('<?= $route['name'] ?>_index');
    }
}
