<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Writes a plan: the files it creates, the files it adds to — and nothing else.
 *
 * Then, when the configuration allows it, the PHP files just written go through the project's own
 * Rector and php-cs-fixer: a constant added through the syntax tree is printed in php-parser's
 * style, and the gate of the project is the judge of style, not the bundle.
 */
final readonly class Writer
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * @return list<string> the paths written, relative to the project
     */
    public function write(Plan $plan): array
    {
        $written = [];

        foreach ($plan->entries() as $entry) {
            if (!$entry->writes() || null === $entry->content) {
                continue;
            }

            $this->filesystem->dumpFile($plan->context->projectDir.'/'.$entry->path, $entry->content);
            $written[] = $entry->path;
        }

        return array_values(array_unique($written));
    }

    /**
     * Rector, then php-cs-fixer, each with the project's own configuration and on the PHP files just
     * written only: the project's rules decide, whatever they are.
     *
     * @param list<string> $paths
     *
     * @return string|null what failed, null otherwise
     */
    public function fixStyle(string $projectDir, array $paths): ?string
    {
        $php = array_values(array_filter($paths, static fn (string $path): bool => str_ends_with($path, '.php')));
        $failures = [];

        $rector = $projectDir.'/vendor/bin/rector';
        if ([] !== $php && is_file($rector) && is_file($projectDir.'/rector.php')) {
            $process = new Process([\PHP_BINARY, $rector, 'process', '--no-progress-bar', '--no-diffs', '--', ...$php], $projectDir, timeout: 300);
            $process->run();
            if (!$process->isSuccessful()) {
                $failures[] = 'Rector: '.trim($process->getErrorOutput()."\n".$process->getOutput());
            }
        }

        $failure = $this->fixer($projectDir, $php);
        if (null !== $failure) {
            $failures[] = 'php-cs-fixer: '.$failure;
        }

        return [] === $failures ? null : implode("\n", $failures);
    }

    /**
     * @param list<string> $php
     */
    private function fixer(string $projectDir, array $php): ?string
    {
        $binary = $projectDir.'/vendor/bin/php-cs-fixer';

        // php-cs-fixer refuses several paths without an explicit configuration file.
        $config = array_first(array_filter([$projectDir.'/.php-cs-fixer.php', $projectDir.'/.php-cs-fixer.dist.php'], is_file(...))) ?? null;

        if ([] === $php || !is_file($binary) || null === $config) {
            return null;
        }

        $process = new Process([\PHP_BINARY, $binary, 'fix', '--quiet', '--config='.$config, '--path-mode=intersection', '--', ...$php], $projectDir, timeout: 300);
        $process->run();

        return $process->isSuccessful() ? null : trim($process->getErrorOutput()."\n".$process->getOutput());
    }
}
