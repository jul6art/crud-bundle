<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Functional;

use Doctrine\Persistence\ManagerRegistry;
use Jul6Art\CrudBundle\Command\MakeCrudCommand;
use Jul6Art\CrudBundle\Tests\Support\Sandbox;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/**
 * Every example of docs/templates.md, played: its blocks marked `file=` are written into a sandbox
 * project, the command runs with the example's configuration, and each brick whose template the
 * example writes must have written its file. A documentation that lies does not pass the gate.
 */
#[CoversNothing]
final class DocumentationExamplesTest extends AbstractFunctionalTestCase
{
    private const string DOCUMENTATION = __DIR__.'/../../docs/templates.md';

    /**
     * @param array<string, string> $files path => content
     */
    #[DataProvider('examples')]
    public function testTheExampleRunsAsWritten(array $files): void
    {
        $sandbox = new Sandbox();
        $filesystem = new Filesystem();

        try {
            foreach ($files as $path => $content) {
                $filesystem->dumpFile($sandbox->dir.'/'.$path, $content);
            }

            $config = Yaml::parse($files['config/packages/crud.yaml'] ?? '');
            self::assertIsArray($config);
            $dev = $config['when@dev'] ?? null;
            self::assertIsArray($dev, 'The example configures the bundle under when@dev.');
            $crud = $dev['crud'] ?? null;
            self::assertIsArray($crud);

            $container = $this->boot(withOrm: true);
            $registry = $container->get('doctrine');
            self::assertInstanceOf(ManagerRegistry::class, $registry);

            /** @var array<string, mixed> $crud */
            $tester = new CommandTester(new MakeCrudCommand($registry, null, [...$crud, 'fix_style' => false], $sandbox->dir, ['fr', 'en'], 'fr'));

            foreach (['Company', 'Contact'] as $entity) {
                self::assertSame(Command::SUCCESS, $tester->execute(['entity' => $entity], ['interactive' => false]), $tester->getDisplay());
            }

            $presets = $crud['presets'] ?? [];
            self::assertIsArray($presets);
            $mode = $crud['mode'] ?? null;
            self::assertIsString($mode);
            $preset = $presets[$mode] ?? [];
            self::assertIsArray($preset);

            foreach ((array) ($preset['bricks'] ?? []) as $brick) {
                if (\is_array($brick) && \is_string($brick['template'] ?? null) && \is_string($brick['target'] ?? null)) {
                    self::assertFileExists($sandbox->dir.'/'.self::path($brick['target']), 'The brick writes its file.');
                }
            }
        } finally {
            $sandbox->remove();
        }
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function examples(): iterable
    {
        $markdown = (string) file_get_contents(self::DOCUMENTATION);
        $sections = preg_split('/^(?=Example \d+ — )/m', $markdown) ?: [];
        array_shift($sections);

        self::assertNotEmpty($sections, 'The documentation holds its examples.');

        foreach ($sections as $section) {
            preg_match_all('/^```\w+ file=(\S+)\n(.*?)^```$/ms', $section, $blocks, \PREG_SET_ORDER);

            $files = [];
            foreach ($blocks as [, $path, $content]) {
                $files[$path] = $content;
            }

            yield strtok($section, "\n") ?: 'example' => [$files];
        }
    }

    /**
     * The file a target pattern names for Contact, in a flat layout.
     */
    private static function path(string $pattern): string
    {
        return (string) preg_replace('#/{2,}#', '/', strtr($pattern, ['{Entity}' => 'Contact', '{module}' => '']));
    }
}
