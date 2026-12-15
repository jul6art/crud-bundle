<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Command;

use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Preset\Addition;
use Jul6Art\CrudBundle\Preset\ModeDetector;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `jul6art:crud:debug [preset]` — a preset as it resolves, the way `debug:config` shows a
 * configuration: each brick, whether it is on by default, where its template comes from (the
 * project or the bundle), the pattern it writes to, what it requires and what it adds.
 *
 * It needs no entity: it is the tool of whoever writes templates and presets.
 */
final class CrudDebugCommand extends Command
{
    private readonly Settings $settings;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config, string $projectDir)
    {
        $this->settings = new Settings($config, $projectDir);
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addArgument('preset', InputArgument::OPTIONAL, 'The preset; the mode of the project when left out');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $registry = $this->settings->registry();
        $templates = $this->settings->templates();

        try {
            $name = $input->getArgument('preset');
            $name = \is_string($name) && '' !== $name ? $name : ('' !== $this->settings->mode ? $this->settings->mode : new ModeDetector()->detect());
            $preset = $registry->get($name);
        } catch (CrudException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->title(\sprintf('Preset "%s"%s', $preset->name, null === $preset->extends ? '' : ' (extends '.$preset->extends.')'));
        if (null !== $preset->description) {
            $io->text($preset->description);
        }

        $rows = [];
        foreach ($preset->bricks as $name => $brick) {
            $on = $this->settings->defaults[$name] ?? $brick->enabled;
            $template = null === $brick->template ? '—' : \sprintf('%s (%s)', $brick->template, $templates->source($brick->template));
            $additions = array_map(static fn (Addition $addition): string => $addition->kind.(null !== $addition->class ? ' → '.$addition->class : (null !== $addition->file ? ' → '.$addition->file : '')), $brick->additions);

            $rows[] = [
                $name,
                $brick->group ?? '',
                $on ? 'on' : 'option',
                $template,
                $brick->target ?? '—',
                implode(', ', [...array_map(static fn (string $r): string => 'brick '.$r, $brick->requires), ...array_map(static fn (string $p): string => 'package '.$p, $brick->packages)]),
                implode("\n", $additions),
            ];
        }

        $io->table(['Brick', 'Group', 'Default', 'Template', 'Target', 'Requires', 'Adds'], $rows);

        $options = [];
        foreach ($preset->options as $key => $value) {
            $options[] = [$key, $value];
        }
        if ([] !== $options) {
            $io->table(['Option', 'Default'], $options);
        }

        $io->text(\sprintf('Templates: %s first, then the bundle. Presets: %s.', $this->settings->templatesDir, implode(', ', $registry->names())));

        return Command::SUCCESS;
    }
}
