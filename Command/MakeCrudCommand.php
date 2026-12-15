<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Command;

use Composer\Autoload\ClassLoader;
use Doctrine\Persistence\ManagerRegistry;
use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Generation\Context;
use Jul6Art\CrudBundle\Generation\OutputValidator;
use Jul6Art\CrudBundle\Generation\Plan;
use Jul6Art\CrudBundle\Generation\PlanEntry;
use Jul6Art\CrudBundle\Generation\Planner;
use Jul6Art\CrudBundle\Generation\Renderer;
use Jul6Art\CrudBundle\Generation\ResourceProbe;
use Jul6Art\CrudBundle\Generation\Writer;
use Jul6Art\CrudBundle\Model\EntityModel;
use Jul6Art\CrudBundle\Model\EntityReader;
use Jul6Art\CrudBundle\Model\FieldModel;
use Jul6Art\CrudBundle\Model\ModelCatalog;
use Jul6Art\CrudBundle\Preset\Brick;
use Jul6Art\CrudBundle\Preset\ModeDetector;
use Jul6Art\CrudBundle\Preset\Preset;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Twig\Environment;

/**
 * `jul6art:make:crud` — and `jul6art:make:<group>`, the same command limited to one group.
 *
 * It reads the entity's mapping, resolves the preset of the project, shows the plan — every file
 * created, kept, added to, every snippet and every signal — and writes only once the plan is
 * accepted. `--dry-run` stops at the plan, `--print` shows what each file would contain.
 */
final class MakeCrudCommand extends Command
{
    private readonly Settings $settings;

    /** @var list<string> the `--no-<brick>` options this command declared */
    private array $switches = [];

    /**
     * @param array<string, mixed> $config
     * @param list<string>         $enabledLocales
     */
    public function __construct(
        private readonly ?ManagerRegistry $registry,
        private readonly ?Environment $twig,
        array $config,
        string $projectDir,
        private readonly array $enabledLocales = [],
        private readonly string $defaultLocale = 'en',
        private readonly ?string $group = null,
        private readonly ?object $resources = null,
    ) {
        $this->settings = new Settings($config, $projectDir);
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('entity', InputArgument::OPTIONAL, 'The entity: its short name (Contact) or its class')
            ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'The preset: backoffice, api-platform, web, admin, api, or a preset of the project')
            ->addOption('module', null, InputOption::VALUE_REQUIRED, 'The module (layout: modules), read from the entity\'s namespace when left out')
            ->addOption('only', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only these bricks or groups (comma-separated allowed)')
            ->addOption('with', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Switch on these optional bricks: manager, factory, export, mercure, audit…')
            ->addOption('without', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Switch off these bricks or groups')
            ->addOption('route-prefix', null, InputOption::VALUE_REQUIRED, 'The prefix of the routes (/admin/contacts is {route_prefix}/{entities_kebab})')
            ->addOption('tenant', null, InputOption::VALUE_REQUIRED, 'The relation to the tenant (organization)')
            ->addOption('autocomplete', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Relations served by an autocomplete field')
            ->addOption('locales', null, InputOption::VALUE_REQUIRED, 'The locales of the translation files: fr,en')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show the plan, write nothing')
            ->addOption('print', null, InputOption::VALUE_NONE, 'Show what each file would contain')
        ;

        // `--no-<brick>` for every brick and group a preset knows: the pro bundle's spelling.
        try {
            $registry = $this->settings->registry();
            $names = [];
            foreach ($registry->names() as $preset) {
                foreach ($registry->get($preset)->bricks as $name => $brick) {
                    $names[$name] = true;
                    if (null !== $brick->group) {
                        $names[$brick->group] = true;
                    }
                }
            }
            ksort($names);
            foreach (array_keys($names) as $name) {
                $this->addOption('no-'.$name, null, InputOption::VALUE_NONE, \sprintf('Switch off "%s"', $name));
                $this->switches[] = (string) $name;
            }
        } catch (CrudException) {
            // A broken project preset is reported when the command runs, with its reason.
        }
    }

    #[\Override]
    protected function interact(InputInterface $input, OutputInterface $output): void
    {
        if (null !== $input->getArgument('entity') || !$this->registry instanceof ManagerRegistry) {
            return;
        }

        $reader = new EntityReader($this->registry);
        $question = new Question('The entity (e.g. <fg=yellow>Contact</>)');
        $question->setAutocompleterValues(array_map(static fn (string $class): string => substr($class, (int) strrpos('\\'.$class, '\\')), $reader->entityClasses()));
        $question->setValidator(static fn (mixed $value): string => \is_string($value) && '' !== trim($value) ? $value : throw new CrudException('The entity cannot be blank.'));

        $input->setArgument('entity', new SymfonyStyle($input, $output)->askQuestion($question));
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $context = $this->context($input, $io);
            $plan = new Planner(
                $this->settings->templates(),
                new Renderer(),
                new OutputValidator($this->twig),
                models: new ModelCatalog($this->registry instanceof ManagerRegistry ? new EntityReader($this->registry) : null, $context->entity->tenant()?->name),
                resources: new ResourceProbe($this->resources),
            )->plan($context);
        } catch (CrudException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $this->show($plan, $io, (bool) $input->getOption('print'));

        if ((bool) $input->getOption('dry-run')) {
            $io->note('Dry run: nothing was written.');

            return Command::SUCCESS;
        }

        if (!$plan->writesAnything()) {
            $io->note('Nothing to write: every file exists already.');

            return Command::SUCCESS;
        }

        if ($input->isInteractive() && !$io->confirm('Write these files?', true)) {
            $io->note('Nothing was written.');

            return Command::SUCCESS;
        }

        $writer = new Writer();
        $written = $writer->write($plan);

        if ($this->settings->fixStyle) {
            $failure = $writer->fixStyle($this->settings->projectDir, $written);
            if (null !== $failure) {
                $io->warning("The files could not be put in the project's style:\n".$failure);
            }
        }

        $io->success(\sprintf('%d file(s) written.', \count($written)));
        $this->afterwards($plan, $io);

        return Command::SUCCESS;
    }

    private function context(InputInterface $input, SymfonyStyle $io): Context
    {
        if (!$this->registry instanceof ManagerRegistry) {
            throw new CrudException('Doctrine is not installed: the command reads the entity from its mapping.');
        }

        $registry = $this->settings->registry();
        $mode = $this->string($input, 'mode') ?? ('' !== $this->settings->mode ? $this->settings->mode : null);

        if (null === $mode) {
            $mode = new ModeDetector()->detect();
            $io->note(\sprintf('No crud.mode: the installed packages say "%s". Write it in config/packages/crud.yaml to stop guessing.', $mode));
        }

        $preset = $registry->get($mode);
        if ($preset->abstract) {
            throw new CrudException(\sprintf('The preset "%s" is abstract: it is only extended.', $mode));
        }

        $reader = new EntityReader($this->registry);
        $tenant = $this->string($input, 'tenant') ?? $this->settings->tenant;
        $name = $input->getArgument('entity');
        $entity = $reader->read($reader->resolve(\is_string($name) ? $name : '', $this->settings->rootNamespace), $tenant);

        if (null !== $tenant && !$entity->tenant() instanceof FieldModel) {
            $io->note(\sprintf('%s has no relation "%s": generated without a tenant.', $entity->short, $tenant));
            $tenant = null;
        }

        $options = [...$preset->options, ...$this->settings->options];
        $options['route_prefix'] = $this->string($input, 'route-prefix') ?? $this->settings->routePrefix ?? ($options['route_prefix'] ?? '');
        $options['tenant'] = $tenant ?? '';
        $options['autocomplete'] = $this->list($input, 'autocomplete');

        return new Context(
            $entity,
            $preset,
            $this->enabled($input, $preset),
            $this->module($input, $entity),
            $options,
            $this->locales($input),
            $this->settings->rootNamespace,
            $this->settings->projectDir,
            $this->settings->modulePath,
        );
    }

    /**
     * @return list<string>
     */
    private function enabled(InputInterface $input, Preset $preset): array
    {
        $with = $this->list($input, 'with');
        $without = $this->list($input, 'without');
        $only = $this->list($input, 'only');

        if (null !== $this->group) {
            $only[] = $this->group;
        }

        // Only the switches declared above: `--no-interaction` is not a brick.
        foreach ($this->switches as $name) {
            if (true === $input->getOption('no-'.$name)) {
                $without[] = $name;
            }
        }

        foreach ([...$with, ...$without, ...$only] as $name) {
            if (!$preset->brick($name) instanceof Brick && !\in_array($name, $preset->groups(), true)) {
                throw new CrudException(\sprintf('The preset "%s" has no brick or group "%s". Its bricks: %s.', $preset->name, $name, implode(', ', array_keys($preset->bricks))));
            }
        }

        $enabled = [];
        foreach ($preset->bricks as $name => $brick) {
            $on = $this->settings->defaults[$name] ?? $brick->enabled;
            $on = $on || \in_array($name, $with, true) || \in_array($brick->group, $with, true);

            if (\in_array($name, $without, true) || (null !== $brick->group && \in_array($brick->group, $without, true))) {
                $on = false;
            }

            if ([] !== $only) {
                $named = \in_array($name, $only, true);
                $on = $named || ($on && null !== $brick->group && \in_array($brick->group, $only, true));
            }

            if ($on) {
                $enabled[] = $name;
            }
        }

        return $enabled;
    }

    private function module(InputInterface $input, EntityModel $entity): ?string
    {
        $module = $this->string($input, 'module');
        if (null !== $module || 'modules' !== $this->settings->layout) {
            return $module;
        }

        $pattern = '#^'.preg_quote($this->settings->rootNamespace.'\\', '#')
            .str_replace(preg_quote('{Module}', '#'), '([A-Za-z0-9_]+)', preg_quote(str_replace('/', '\\', $this->settings->modulePath), '#')).'\\\\#';

        return 1 === preg_match($pattern, $entity->namespace.'\\', $matches) ? $matches[1] : null;
    }

    /**
     * @return list<string>
     */
    private function locales(InputInterface $input): array
    {
        $locales = $this->list($input, 'locales');

        return [] !== $locales ? $locales : ([] !== $this->settings->locales ? $this->settings->locales : ([] !== $this->enabledLocales ? array_values($this->enabledLocales) : [$this->defaultLocale]));
    }

    private function show(Plan $plan, SymfonyStyle $io, bool $print): void
    {
        $context = $plan->context;
        $io->title(\sprintf('%s · %s · %d field(s) read', $context->preset->name, $context->entity->class, \count($context->entity->fields)));

        $rows = [];
        foreach ($plan->entries() as $entry) {
            if (PlanEntry::SNIPPET === $entry->status) {
                continue;
            }
            $rows[] = [$entry->label(), $entry->path, $entry->detail ?? ''];
        }

        $io->table(['', 'File', ''], $rows);

        foreach ($plan->entries(PlanEntry::SNIPPET) as $entry) {
            $io->section(\sprintf('Snippet to paste · %s', $entry->path));
            $io->writeln((string) $entry->content);
        }

        foreach ($plan->entries(PlanEntry::ALIGN) as $entry) {
            $io->section(\sprintf('To align by hand · %s', $entry->path));
            $io->writeln((string) $entry->content);
        }

        if ($print) {
            foreach ($plan->entries() as $entry) {
                if ($entry->writes()) {
                    $io->section($entry->path);
                    $io->writeln((string) $entry->content, OutputInterface::OUTPUT_RAW);
                }
            }
        }
    }

    private function afterwards(Plan $plan, SymfonyStyle $io): void
    {
        $snippets = \count($plan->entries(PlanEntry::SNIPPET)) + \count($plan->entries(PlanEntry::ALIGN));
        if ($snippets > 0) {
            $io->note(\sprintf('%d snippet(s) above are yours to paste: the command never writes them.', $snippets));
        }

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            if ($loader->isClassMapAuthoritative()) {
                $io->warning('The class map of Composer is authoritative: run "composer dump-autoload" before anything else, the application cannot load the new classes until then.');

                return;
            }
        }
    }

    private function string(InputInterface $input, string $option): ?string
    {
        $value = $input->getOption($option);

        return \is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function list(InputInterface $input, string $option): array
    {
        $value = $input->getOption($option);
        $items = [];

        foreach ((array) $value as $item) {
            foreach (explode(',', \is_scalar($item) ? (string) $item : '') as $part) {
                if ('' !== trim($part)) {
                    $items[] = trim($part);
                }
            }
        }

        return $items;
    }
}
