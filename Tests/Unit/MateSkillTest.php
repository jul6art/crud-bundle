<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Command\MakeCrudCommand;
use Jul6Art\CrudBundle\DependencyInjection\CrudExtension;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Yaml\Yaml;

/**
 * The skill that Symfony AI Mate installs for the coding agents: found where composer.json says, and naming only what the
 * commands really have. An agent types what it reads.
 */
#[CoversNothing]
final class MateSkillTest extends TestCase
{
    private const string ROOT = __DIR__.'/../..';

    public function testMateFindsTheSkill(): void
    {
        $composer = json_decode((string) file_get_contents(self::ROOT.'/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertIsArray($composer['extra']);
        self::assertSame(['skills' => ['Resources/skills']], $composer['extra']['ai-mate'] ?? null);

        self::assertSame(1, preg_match('/\A---\n(.+?)\n---\n/s', self::skill(), $matches));
        $header = Yaml::parse($matches[1]);
        self::assertIsArray($header);
        self::assertSame('generate-crud', $header['name']);
        self::assertIsString($header['description']);
        self::assertLessThanOrEqual(1024, \strlen($header['description']));
    }

    public function testItNamesOnlyRealCommandsAndOptions(): void
    {
        $container = new ContainerBuilder(new ParameterBag(['kernel.project_dir' => self::ROOT, 'kernel.environment' => 'test']));
        new CrudExtension()->load([], $container);
        $registered = [];
        foreach ($container->findTaggedServiceIds('console.command') as $tags) {
            self::assertIsArray($tags);
            foreach ($tags as $tag) {
                self::assertIsArray($tag);
                self::assertIsString($tag['command']);
                $registered[] = $tag['command'];
            }
        }

        // "`jul6art:make:voter`, `:form`": the short ones belong to the first.
        preg_match_all('/`:([a-z]+)`/', self::skill(), $short);
        preg_match_all('/jul6art:[a-z:]+[a-z]/', self::skill(), $long);
        $named = [...array_unique($long[0]), ...array_map(static fn (string $group): string => 'jul6art:make:'.$group, $short[1])];
        self::assertContains('jul6art:make:fixtures', $named);
        self::assertSame([], array_diff($named, $registered));

        $options = (string) file_get_contents((string) new \ReflectionClass(MakeCrudCommand::class)->getFileName());
        preg_match_all('/(?<!-)--([a-z][a-z-]*)/', self::skill(), $written);
        foreach (array_diff(array_unique($written[1]), ['no-interaction']) as $option) {
            self::assertStringContainsString(\sprintf("addOption('%s'", $option), $options);
        }
    }

    private static function skill(): string
    {
        return (string) file_get_contents(self::ROOT.'/Resources/skills/generate-crud/SKILL.md');
    }
}
