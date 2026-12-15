<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Composer\InstalledVersions;
use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Model\FieldModel;
use Jul6Art\CrudBundle\Model\ModelCatalog;
use Jul6Art\CrudBundle\Model\Naming;
use Jul6Art\CrudBundle\Preset\Addition;
use Jul6Art\CrudBundle\Preset\Brick;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Builds the plan of a run: every file rendered, read back and compared with the disk, every
 * addition applied in memory, before a single byte is written.
 *
 * The order is the preset's. A file that exists is never rendered over; an addition to a file a
 * brick creates in the same run is applied to the content about to be written.
 */
final readonly class Planner
{
    public function __construct(
        private TemplateLocator $templates,
        private Renderer $renderer = new Renderer(),
        private OutputValidator $validator = new OutputValidator(),
        private Naming $naming = new Naming(),
        private YamlAppender $yaml = new YamlAppender(),
        private ModelCatalog $models = new ModelCatalog(),
        private ResourceProbe $resources = new ResourceProbe(),
    ) {
    }

    public function plan(Context $context): Plan
    {
        $context = $this->withPackages($context, $plan = new Plan($context));
        $plan = $this->rebase($plan, $context);
        $paths = new PathResolver($context);
        $classes = $this->classes($context, $paths);
        $errors = [];

        foreach ($context->bricks() as $brick) {
            if ($brick->writesFile()) {
                $this->file($plan, $context, $paths, $classes, $brick, $errors);
            }

            foreach ($brick->additions as $addition) {
                $this->addition($plan, $context, $paths, $classes, $brick, $addition, $errors);
            }
        }

        if ([] !== $errors) {
            throw new CrudException("Nothing was written: what these templates render does not read back.\n".implode("\n", $errors));
        }

        $this->repositoryDeclaration($plan, $context, $classes);
        $this->audit($plan, $context);

        return $plan;
    }

    /**
     * Leaves out the bricks whose packages are missing, and the bricks requiring them.
     */
    private function withPackages(Context $context, Plan $plan): Context
    {
        $enabled = $context->enabled;

        do {
            $removed = false;
            foreach ($context->preset->bricks as $name => $brick) {
                if (!\in_array($name, $enabled, true)) {
                    continue;
                }

                $missing = array_values(array_filter($brick->packages, static fn (string $package): bool => !InstalledVersions::isInstalled($package)));
                $required = array_values(array_filter($brick->requires, fn (string $required): bool => !\in_array($required, $enabled, true) && !$this->exists($context, $required)));

                if ([] === $missing && [] === $required) {
                    continue;
                }

                $enabled = array_values(array_diff($enabled, [$name]));
                $removed = true;

                // A brick that follows an option nobody asked for (the test of a voter left off)
                // goes quietly; one that loses a brick on by default, or a package, says why.
                $quiet = [] === $missing && [] === array_filter($required, static function (string $required) use ($context): bool {
                    $brick = $context->preset->brick($required);

                    return !$brick instanceof Brick || $brick->enabled;
                });
                if ($quiet) {
                    continue;
                }

                $plan->add(new PlanEntry(PlanEntry::SIGNAL, $name, $name, detail: [] !== $missing
                    ? \sprintf('left out: %s is not installed', implode(', ', $missing))
                    : \sprintf('left out: it requires %s, which is neither generated nor there', implode(', ', $required))));
            }
        } while ($removed);

        return new Context($context->entity, $context->preset, $enabled, $context->module, $context->options, $context->locales, $context->rootNamespace, $context->projectDir, $context->modulePath);
    }

    private function exists(Context $context, string $brick): bool
    {
        $target = $context->preset->brick($brick)?->target;
        $paths = new PathResolver($context);

        return null !== $target && !$paths->isPerLocale($target) && is_file($context->projectDir.'/'.$paths->path($target));
    }

    private function rebase(Plan $plan, Context $context): Plan
    {
        $rebased = new Plan($context);
        foreach ($plan->entries() as $entry) {
            $rebased->add($entry);
        }

        return $rebased;
    }

    private function classes(Context $context, PathResolver $paths): ClassMap
    {
        $classes = ['entity' => $context->entity->class];

        // A brick switched off for this run still has a class when its file is there: a test
        // generated on its own names the controller generated the day before.
        foreach ($context->preset->bricks as $name => $brick) {
            if (null === $brick->target || !str_ends_with($brick->target, '.php') || $paths->isPerLocale($brick->target)) {
                continue;
            }

            if ($context->isEnabled($name) || $this->exists($context, $name)) {
                $classes[$name] = $paths->classForPath($paths->path($brick->target));
            }
        }

        if (null !== $context->entity->repositoryClass) {
            $classes['repository'] = $context->entity->repositoryClass;
        }

        return new ClassMap($classes);
    }

    /**
     * @param list<string> $errors
     */
    private function file(Plan $plan, Context $context, PathResolver $paths, ClassMap $classes, Brick $brick, array &$errors): void
    {
        $target = (string) $brick->target;
        $locales = $paths->isPerLocale($target) ? $context->locales : [null];

        foreach ($locales as $locale) {
            $path = $paths->path($target, $locale);

            if ('repository' === $brick->name && null !== $context->entity->repositoryClass && $context->entity->repositoryClass !== $this->safeClassForPath($paths, $path)) {
                $plan->add(new PlanEntry(PlanEntry::SKIP, $path, $brick->name, detail: 'the mapping declares '.$context->entity->repositoryClass));

                continue;
            }

            if (is_file($context->projectDir.'/'.$path)) {
                $plan->add(new PlanEntry(PlanEntry::SKIP, $path, $brick->name, detail: 'exists'));

                continue;
            }

            $content = $this->render($context, $paths, $classes, (string) $brick->template, $path, $locale);
            $error = $this->validator->validate($path, $content);

            if (null !== $error) {
                $errors[] = \sprintf('  %s (template %s): %s', $path, $brick->template, $error);

                continue;
            }

            $plan->add(new PlanEntry(PlanEntry::CREATE, $path, $brick->name, $content));
        }
    }

    /**
     * @param list<string> $errors
     */
    private function addition(Plan $plan, Context $context, PathResolver $paths, ClassMap $classes, Brick $brick, Addition $addition, array &$errors): void
    {
        if ('snippet' === $addition->kind) {
            $label = null === $addition->label ? $brick->name : $this->label($paths, $addition->label);
            $plan->add(new PlanEntry(PlanEntry::SNIPPET, $label, $brick->name, $this->render($context, $paths, $classes, (string) $addition->template, $label, null)));

            return;
        }

        if ('yaml' === $addition->kind) {
            $file = (string) $addition->file;
            foreach ($paths->isPerLocale($file) ? $context->locales : [null] as $locale) {
                $path = $paths->path($file, $locale);
                $block = $this->render($context, $paths, $classes, (string) $addition->template, $path, $locale);
                $error = $this->validator->validate($path, $block);

                if (null !== $error) {
                    $errors[] = \sprintf('  %s (template %s): %s', $path, $addition->template, $error);

                    continue;
                }

                [$status, $content] = $this->yaml->append($this->current($plan, $context, $path), $block);
                $this->record($plan, $path, $brick->name, $status, $content, $block, 'YAML keys');
            }

            return;
        }

        $path = $this->classFile($plan, $context, $paths, $classes, (string) $addition->class);
        if (null === $path) {
            $plan->add(new PlanEntry(PlanEntry::SIGNAL, (string) $addition->class, $brick->name, detail: 'no such class: nothing can be added to it'));

            return;
        }

        if ($addition->unlessResource && $this->resources->isResource($this->targetClass($context, $paths, $classes, (string) $addition->class))) {
            $plan->add(new PlanEntry(PlanEntry::SIGNAL, $path, $brick->name, detail: 'already exposed by API Platform: left as it is — check the route and the filters the screens expect'));

            return;
        }

        $current = $this->current($plan, $context, $path) ?? '';
        $editor = new ClassEditor($current);

        if ('constant' === $addition->kind) {
            $statuses = [];
            $code = [];
            foreach ($addition->constants as $name => $value) {
                $name = $paths->value($name);
                $value = $paths->value($value);
                $statuses[] = $editor->addConstant($name, $value);
                $code[] = \sprintf("public const string %s = '%s';", $name, $value);
            }

            $this->record($plan, $path, $brick->name, $this->worst($statuses), $editor->code(), implode("\n", $code), \count($code).' constant(s)');

            return;
        }

        if ('attribute' === $addition->kind) {
            $code = $this->render($context, $paths, $classes, (string) $addition->template, $path, null);
            $results = $editor->addAttributes($code, array_map($paths->className(...), $addition->uses));
            $differs = array_keys(array_filter($results, static fn (string $status): bool => ClassEditor::DIFFERS === $status));
            $status = $this->worst(array_values($results));
            $this->record($plan, $path, $brick->name, $status, $editor->code(), [] === $differs ? $code : implode("\n", $differs), \count($results).' attribute(s)');

            return;
        }

        $name = $paths->className((string) $addition->name);
        $status = 'trait' === $addition->kind ? $editor->addTrait($name) : $editor->addInterface($name);
        $this->record($plan, $path, $brick->name, $status, $editor->code(), $name, $addition->kind.' '.$name);
    }

    /**
     * @param list<string> $statuses
     */
    private function worst(array $statuses): string
    {
        return match (true) {
            \in_array(ClassEditor::ADDED, $statuses, true) => ClassEditor::ADDED,
            \in_array(ClassEditor::DIFFERS, $statuses, true) => ClassEditor::DIFFERS,
            default => ClassEditor::PRESENT,
        };
    }

    private function record(Plan $plan, string $path, string $brick, string $status, string $content, string $code, string $detail): void
    {
        $pending = $plan->pending($path);

        if (ClassEditor::ADDED === $status) {
            // Several additions to one file: one entry, which says all of them.
            if ($pending instanceof PlanEntry && PlanEntry::ADD === $pending->status && null !== $pending->detail) {
                $detail = $pending->detail.', '.$detail;
            }
            $entry = new PlanEntry($pending instanceof PlanEntry && PlanEntry::CREATE === $pending->status ? PlanEntry::CREATE : PlanEntry::ADD, $path, $brick, $content, $detail);
            $pending instanceof PlanEntry ? $plan->replace($pending, $entry) : $plan->add($entry);

            return;
        }

        $plan->add(ClassEditor::PRESENT === $status
            ? new PlanEntry(PlanEntry::PRESENT, $path, $brick, detail: $detail)
            : new PlanEntry(PlanEntry::ALIGN, $path, $brick, $code, $detail.': a member of that name differs'));
    }

    /**
     * The content a file will have: what this run is about to write, else what is on disk.
     */
    private function current(Plan $plan, Context $context, string $path): ?string
    {
        $pending = $plan->pending($path);
        if ($pending instanceof PlanEntry) {
            return $pending->content;
        }

        $file = $context->projectDir.'/'.$path;

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    /**
     * Where a snippet goes: a path pattern, or `class:<pattern>` for the file of a class, so that the
     * label follows a class the project keeps elsewhere (superp's DefaultRolePermissions).
     */
    private function label(PathResolver $paths, string $label): string
    {
        if (!str_starts_with($label, 'class:')) {
            return $paths->path($label);
        }

        $class = $paths->className(substr($label, 6));
        if (class_exists($class)) {
            $file = new \ReflectionClass($class)->getFileName();
            $root = $paths->projectDir();
            if (\is_string($file) && str_starts_with($file, $root.'/')) {
                return substr($file, \strlen($root) + 1);
            }
        }

        try {
            return $paths->pathForClass($class);
        } catch (CrudException) {
            return $class;
        }
    }

    private function targetClass(Context $context, PathResolver $paths, ClassMap $classes, string $target): string
    {
        if ('entity' === $target) {
            return $context->entity->class;
        }

        if (str_starts_with($target, 'brick:')) {
            return $classes->has(substr($target, 6)) ? $classes->fqcn(substr($target, 6)) : '';
        }

        return $paths->className($target);
    }

    private function classFile(Plan $plan, Context $context, PathResolver $paths, ClassMap $classes, string $target): ?string
    {
        if (str_starts_with($target, 'brick:') || 'entity' === $target) {
            $brick = 'entity' === $target ? 'entity' : substr($target, 6);
            if (!$classes->has($brick)) {
                return null;
            }
            $class = $classes->fqcn($brick);
        } else {
            $class = $paths->className($target);
        }

        if (class_exists($class) || interface_exists($class) || trait_exists($class)) {
            $file = new \ReflectionClass($class)->getFileName();
            if (\is_string($file) && str_starts_with($file, $context->projectDir.'/')) {
                return substr($file, \strlen($context->projectDir) + 1);
            }
        }

        $path = $paths->pathForClass($class);

        return $plan->pending($path) instanceof PlanEntry || is_file($context->projectDir.'/'.$path) ? $path : null;
    }

    private function safeClassForPath(PathResolver $paths, string $path): ?string
    {
        try {
            return $paths->classForPath($path);
        } catch (CrudException) {
            return null;
        }
    }

    /**
     * A repository generated for an entity whose mapping names none: Doctrine would never hand it
     * out. The one-line change to the mapping is shown, not made — it edits an attribute's
     * arguments, which an addition never does.
     */
    private function repositoryDeclaration(Plan $plan, Context $context, ClassMap $classes): void
    {
        if (null !== $context->entity->repositoryClass || !$classes->has('repository')) {
            return;
        }

        foreach ($plan->entries(PlanEntry::CREATE) as $entry) {
            if ('repository' === $entry->brick) {
                $plan->add(new PlanEntry(PlanEntry::SNIPPET, $this->entityPath($context), 'repository', \sprintf('#[ORM\Entity(repositoryClass: %s::class)]', '\\'.$classes->fqcn('repository')), 'the mapping must name the repository'));
            }
        }
    }

    /**
     * The symmetry the form standard asks for: a column that refuses NULL has `NotBlank` or
     * `NotNull`, a column with a length has `Length(max:)`. Reported, never added: a constraint is a
     * rule about the data, and the person who maps the column decides it.
     */
    private function audit(Plan $plan, Context $context): void
    {
        if (!class_exists(NotBlank::class)) {
            return;
        }

        $reflection = new \ReflectionClass($context->entity->class);
        $path = $this->entityPath($context);

        foreach ($context->entity->editableFields() as $field) {
            if (!$reflection->hasProperty($field->name)) {
                continue;
            }

            $constraints = array_map(
                static fn (\ReflectionAttribute $attribute): string => $attribute->getName(),
                $reflection->getProperty($field->name)->getAttributes(),
            );

            $short = array_map(static fn (string $class): string => substr($class, (int) strrpos('\\'.$class, '\\')), $constraints);

            if ($field->isRequired() && 'boolean' !== $field->kind && [] === array_intersect($short, ['NotBlank', 'NotNull'])) {
                $plan->add(new PlanEntry(PlanEntry::SIGNAL, $path, null, detail: \sprintf('%s::$%s: NOT NULL column without NotBlank nor NotNull', $context->entity->short, $field->name)));
            }

            if (null !== $field->length && !\in_array('Length', $short, true) && $this->isString($field)) {
                $plan->add(new PlanEntry(PlanEntry::SIGNAL, $path, null, detail: \sprintf('%s::$%s: length %d without Length(max: %d)', $context->entity->short, $field->name, $field->length, $field->length)));
            }
        }

        $widget = $context->option('native_select_unless');
        if ('' !== $widget && !InstalledVersions::isInstalled($widget)) {
            foreach ($context->entity->editableFields() as $field) {
                if (\in_array($field->kind, ['relation', 'collection', 'enum'], true)) {
                    $plan->add(new PlanEntry(PlanEntry::SIGNAL, $path, null, detail: \sprintf('%s::$%s renders a native <select>: %s is not installed', $context->entity->short, $field->name, $widget)));
                }
            }
        }
    }

    private function isString(FieldModel $field): bool
    {
        return \in_array($field->kind, ['string', 'email', 'url', 'phone'], true);
    }

    private function entityPath(Context $context): string
    {
        $file = (string) new \ReflectionClass($context->entity->class)->getFileName();

        return str_starts_with($file, $context->projectDir.'/') ? substr($file, \strlen($context->projectDir) + 1) : $file;
    }

    /**
     * The route prefix as a path and as a route name: `/admin` and `admin_contact`.
     *
     * @return array{path: string, name: string}
     */
    private function route(Context $context): array
    {
        $prefix = rtrim($context->option('route_prefix'), '/');
        $base = trim(str_replace(['/', '-'], '_', $prefix), '_');

        return [
            'path' => $prefix.'/'.$context->entity->pluralKebab,
            'name' => $context->option('route_name_prefix').('' === $base ? '' : $base.'_').$context->entity->snake,
        ];
    }

    /**
     * The class of the permission codes — `$codes` in a template: `fqcn`, `short`, and `twig` (the
     * class name with its backslashes doubled, for `constant()`). The `permission_codes` option of
     * the preset, which a project overrides in its configuration (`crud.options`).
     *
     * @return array{fqcn: string, short: string, twig: string}
     */
    private function codes(Context $context, PathResolver $paths): array
    {
        $class = $paths->className($context->option('permission_codes', '{root}\\Security\\PermissionCodes'));

        return [
            'fqcn' => $class,
            'short' => substr($class, (int) strrpos('\\'.$class, '\\')),
            'twig' => str_replace('\\', '\\\\', $class),
        ];
    }

    private function render(Context $context, PathResolver $paths, ClassMap $classes, string $template, string $path, ?string $locale): string
    {
        $namespace = '';
        $className = '';

        if (str_ends_with($path, '.php')) {
            $class = $this->safeClassForPath($paths, $path);
            if (null !== $class) {
                $position = (int) strrpos($class, '\\');
                $namespace = substr($class, 0, $position);
                $className = substr($class, $position + 1);
            }
        }

        // Where every brick of the preset writes, so that a controller renders the templates the
        // screen bricks create — wherever a project moved them.
        $targets = [];
        foreach ($context->preset->bricks as $name => $brick) {
            if (null !== $brick->target && !$paths->isPerLocale($brick->target)) {
                $targets[$name] = $paths->path($brick->target);
            }
        }

        return $this->renderer->render($this->templates->locate($template), [
            'entity' => $context->entity,
            'classes' => $classes,
            'uses' => new UseStatements($namespace),
            'options' => $context->options,
            'str' => $this->naming,
            'samples' => new SampleValues(),
            'display' => new TwigValues($this->naming),
            'models' => $this->models,
            'rows' => new RowBuilder($this->models),
            'account' => new Account(
                $paths->className(\is_string($context->options['user_class'] ?? null) ? $context->options['user_class'] : Account::AUTH_USER),
                \is_string($context->options['account_ready'] ?? null) ? $paths->className($context->options['account_ready']) : null,
            ),
            'bricks' => new BrickSet($context->enabled),
            'paths' => $paths,
            'targets' => $targets,
            'route' => $this->route($context),
            'codes' => $this->codes($context, $paths),
            'namespace' => $namespace,
            'class_name' => $className,
            'locale' => $locale,
            'locales' => $context->locales,
            'target' => $path,
            'mode' => $context->preset->name,
            'module' => $context->module,
            'root' => $context->rootNamespace,
        ]);
    }
}
