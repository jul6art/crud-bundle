<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Command;

use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Preset\Addition;
use Jul6Art\CrudBundle\Preset\ModeDetector;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;

/**
 * `jul6art:crud:template <brick>` — copies the bundle's template of a brick, and those of its
 * additions, into the project's templates directory, at the same relative path: from then on the
 * project's copy is the one used. A template the project has already is never overwritten.
 */
final class CrudTemplateCommand extends Command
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
        $this
            ->addArgument('brick', InputArgument::REQUIRED, 'The brick whose templates to copy (jul6art:crud:debug lists them)')
            ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'The preset the brick belongs to; the mode of the project when left out');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $templates = $this->settings->templates();
        $filesystem = new Filesystem();

        try {
            $mode = $input->getOption('mode');
            $mode = \is_string($mode) && '' !== $mode ? $mode : ('' !== $this->settings->mode ? $this->settings->mode : new ModeDetector()->detect());
            $name = $input->getArgument('brick');
            $name = \is_string($name) ? $name : '';
            $brick = $this->settings->registry()->get($mode)->brick($name)
                ?? throw new CrudException(\sprintf('The preset "%s" has no brick "%s".', $mode, $name));

            $paths = array_values(array_filter([$brick->template, ...array_map(static fn (Addition $addition): ?string => $addition->template, $brick->additions)]));

            foreach ($paths as $template) {
                $destination = $templates->projectPath($template);

                if (is_file($destination)) {
                    $io->text(\sprintf('<comment>kept</comment>    %s (the project has it already)', $destination));

                    continue;
                }

                $filesystem->copy($templates->bundlePath($template), $destination);
                $io->text(\sprintf('<info>copied</info>  %s', $destination));
            }
        } catch (CrudException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success('Edit the copy: from now on it is the one used. "jul6art:make:crud <Entity> --only='.$name.' --dry-run --print" shows what it renders.');

        return Command::SUCCESS;
    }
}
