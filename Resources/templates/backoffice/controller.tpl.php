<?php
$view = static fn (string $brick): string => substr($targets[$brick], \strlen('templates/'));
$repository = $entity->var.'Repository';
$tenant = $entity->tenant();
$voter = $bricks->has('voter') || $classes->has('voter');
$factory = $classes->has('factory');
$unique = array_values(array_filter($entity->uniqueFields(), static fn ($field): bool => \in_array($field->kind, ['string', 'email', 'url', 'phone'], true)));
// The tenant is read from the account through its own typed getter when the account class has one.
$userClass = $paths->className((string) ($options['user_class'] ?? '{root}\\Entity\\User'));
$userShort = substr($userClass, (int) strrpos('\\'.$userClass, '\\'));
$tenantGetter = null !== $tenant && method_exists($userClass, 'get'.ucfirst($tenant->name)) ? 'get'.ucfirst($tenant->name) : null;
$tenantNullable = null !== $tenantGetter && (new \ReflectionMethod($userClass, $tenantGetter)->getReturnType()?->allowsNull() ?? true);
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    $entity->class,
    $classes->fqcn('datatable'),
    $classes->fqcn('form'),
    $classes->fqcn('repository'),
    $codes['fqcn'],
    $voter ? $classes->fqcn('voter') : null,
    $factory ? $classes->fqcn('factory') : null,
    $bricks->has('export') ? $classes->fqcn('export') : null,
    $bricks->has('export') ? 'Jul6Art\DataflowBundle\Io\Http\TabularResponseFactory' : null,
    $bricks->has('export') ? 'Jul6Art\DataflowBundle\Io\Writer\CsvWriter' : null,
    $entity->isSoftDeletable() && [] !== $unique ? 'Jul6Art\CoreBundle\Util\Strings' : null,
    'Jul6Art\AclBundle\Contract\AclUserInterface',
    'Jul6Art\CoreBundle\Controller\BulkActionRunner',
    'Symfony\Bundle\FrameworkBundle\Controller\AbstractController',
    'Symfony\Component\HttpFoundation\RedirectResponse',
    'Symfony\Component\HttpFoundation\Request',
    'Symfony\Component\HttpFoundation\Response',
    'Symfony\Component\Routing\Attribute\Route',
    'Symfony\Component\Security\Http\Attribute\CurrentUser',
    null !== $tenantGetter ? $userClass : null,
    'Symfony\Component\Security\Http\Attribute\IsGranted',
) ?>

/**
 * The screens of <?= $entity->short ?>.
 *
 * The list is a datatable: it reads the API Platform collection, which pages, sorts, searches and
 * filters. This controller renders the shell and the three configurations, and loads no row.
 *
 * Each action carries its permission code (`#[IsGranted]` on the METHOD); a POST also checks its
 * CSRF token, `datatable_action` for a row, `bulk_action` for a selection.
 */
#[Route('<?= $route['path'] ?>', name: '<?= $route['name'] ?>_')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class <?= $class_name ?> extends AbstractController
{
    public function __construct(
        private readonly <?= $classes->short('repository') ?> $<?= $repository ?>,
        private readonly <?= $classes->short('datatable') ?> $dataTable,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_READ)]
    public function index(#[CurrentUser] AclUserInterface $actor): Response
    {
        return $this->render('<?= $view('screen_index') ?>', [
            'columns_config' => $this->dataTable->getColumns(),
            'filters_config' => $this->dataTable->getFilters(),
            'actions_config' => $this->dataTable->getActions($actor),
        ]);
    }
<?php if ($bricks->has('export')): ?>

    /**
     * The CSV export, streamed: the first byte leaves before the last row is read. Exporting is
     * reading by another path, so it takes the code of the list.
     */
    #[Route('/export.csv', name: 'export', methods: ['GET'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_READ)]
    public function export(<?= $classes->short('export') ?> $exporter, TabularResponseFactory $responses, CsvWriter $writer): Response
    {
        return $responses->stream($writer, <?= $classes->short('export') ?>::HEADER, $exporter->rows(), '<?= $entity->pluralSnake ?>');
    }
<?php endif; ?>

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_CREATE)]
    public function new(Request $request<?= null !== $tenantGetter ? ', #[CurrentUser] '.$userShort.' $actor' : (null !== $tenant ? ', #[CurrentUser] AclUserInterface $actor' : '') ?>): Response
    {
        $<?= $entity->var ?> = <?= $factory ? $classes->short('factory').'::create()' : 'new '.$entity->short.'()' ?>;
<?php if (null !== $tenantGetter && $tenantNullable): ?>
        // The tenant comes from the account, never from the request.
        $<?= $tenant->name ?> = $actor-><?= $tenantGetter ?>();
        if (null !== $<?= $tenant->name ?>) {
            $<?= $entity->var ?>->set<?= ucfirst($tenant->name) ?>($<?= $tenant->name ?>);
        }
<?php elseif (null !== $tenantGetter): ?>
        // The tenant comes from the account, never from the request.
        $<?= $entity->var ?>->set<?= ucfirst($tenant->name) ?>($actor-><?= $tenantGetter ?>());
<?php elseif (null !== $tenant): ?>
        // The tenant comes from the account, never from the request.
        if (method_exists($actor, 'get<?= ucfirst($tenant->name) ?>')) {
            $<?= $entity->var ?>->set<?= ucfirst($tenant->name) ?>($actor->get<?= ucfirst($tenant->name) ?>());
        }
<?php endif; ?>
        $form = $this->createForm(<?= $classes->short('form') ?>::class, $<?= $entity->var ?>);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this-><?= $repository ?>->save($<?= $entity->var ?>);
            $this->addFlash('success', '<?= $entity->snake ?>.flash.created');

            return $this->redirectToRoute('<?= $route['name'] ?>_show', ['id' => $<?= $entity->var ?>->get<?= ucfirst($entity->identifier) ?>()]);
        }

        return $this->render('<?= $view('screen_new') ?>', ['form' => $form]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_READ)]
<?php if ($voter): ?>
    #[IsGranted(<?= $classes->short('voter') ?>::VIEW, subject: '<?= $entity->var ?>')]
<?php endif; ?>
    public function show(<?= $entity->short ?> $<?= $entity->var ?>): Response
    {
        return $this->render('<?= $view('screen_show') ?>', ['<?= $entity->var ?>' => $<?= $entity->var ?>]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_UPDATE)]
<?php if ($voter): ?>
    #[IsGranted(<?= $classes->short('voter') ?>::EDIT, subject: '<?= $entity->var ?>')]
<?php endif; ?>
    public function edit(Request $request, <?= $entity->short ?> $<?= $entity->var ?>): Response
    {
        $form = $this->createForm(<?= $classes->short('form') ?>::class, $<?= $entity->var ?>);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this-><?= $repository ?>->save($<?= $entity->var ?>);
            $this->addFlash('success', '<?= $entity->snake ?>.flash.updated');

            return $this->redirectToRoute('<?= $route['name'] ?>_show', ['id' => $<?= $entity->var ?>->get<?= ucfirst($entity->identifier) ?>()]);
        }

        return $this->render('<?= $view('screen_edit') ?>', ['form' => $form, '<?= $entity->var ?>' => $<?= $entity->var ?>]);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE)]
<?php if ($voter): ?>
    #[IsGranted(<?= $classes->short('voter') ?>::DELETE, subject: '<?= $entity->var ?>')]
<?php endif; ?>
    public function delete(Request $request, <?= $entity->short ?> $<?= $entity->var ?>): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('datatable_action', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'flash.invalid_csrf');

            return $this->redirectToRoute('<?= $route['name'] ?>_index');
        }

<?php if ($entity->isSoftDeletable()): ?>
        $this->remove($<?= $entity->var ?>);
        $this-><?= $repository ?>->flush();
<?php else: ?>
        $this-><?= $repository ?>->delete($<?= $entity->var ?>);
<?php endif; ?>
        $this->addFlash('success', '<?= $entity->snake ?>.flash.deleted');

        return $this->redirectToRoute('<?= $route['name'] ?>_index');
    }

    /**
     * The selection, through core-bundle's runner: the CSRF token, the `ids[]`, ONE query for every
     * row, the permission checked row by row, one transaction. ⚠️ The runner never flushes: the
     * flush below is what writes.
     */
    #[Route('/bulk-delete', name: 'bulk_delete', methods: ['POST'])]
    #[IsGranted(<?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE)]
    public function bulkDelete(Request $request, BulkActionRunner $runner): RedirectResponse
    {
        $runner->run($request, <?= $entity->short ?>::class, <?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE, function (<?= $entity->short ?> $<?= $entity->var ?>): void {
<?php if ($entity->isSoftDeletable()): ?>
            $this->remove($<?= $entity->var ?>);
<?php else: ?>
            $this-><?= $repository ?>->delete($<?= $entity->var ?>, false);
<?php endif; ?>
        });
        $this-><?= $repository ?>->flush();

        $this->addFlash('success', '<?= $entity->snake ?>.flash.deleted');

        return $this->redirectToRoute('<?= $route['name'] ?>_index');
    }
<?php if ($entity->isSoftDeletable()): ?>

    /**
     * A soft deletion: the row stays, `deletedAt` is set<?= [] !== $unique ? ', and its unique values are freed so that a new row may take them' : '' ?>.
     */
    private function remove(<?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $<?= $entity->var ?>->softDelete();
<?php foreach ($unique as $field):
    $getter = $entity->getter($field);
    $setter = $entity->setter($field);
    if (null === $getter || null === $setter) {
        continue;
    }
?>
<?php if ($field->nullable): ?>
        if (null !== $<?= $entity->var ?>-><?= $getter ?>()) {
            $<?= $entity->var ?>-><?= $setter ?>(Strings::markDeleted($<?= $entity->var ?>-><?= $getter ?>()));
        }
<?php else: ?>
        $<?= $entity->var ?>-><?= $setter ?>(Strings::markDeleted($<?= $entity->var ?>-><?= $getter ?>()));
<?php endif; ?>
<?php endforeach; ?>
        $this-><?= $repository ?>->save($<?= $entity->var ?>, false);
    }
<?php endif; ?>
}
