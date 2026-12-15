<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Preset\Addition;
use Jul6Art\CrudBundle\Preset\Brick;
use Jul6Art\CrudBundle\Preset\PresetRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PresetRegistry::class)]
#[CoversClass(Brick::class)]
#[CoversClass(Addition::class)]
final class PresetRegistryTest extends TestCase
{
    private const string PRESETS = __DIR__.'/../../Resources/presets';

    public function testTheBundleShipsTheFiveModesOfTheSkeleton(): void
    {
        self::assertSame(['admin', 'api', 'api-platform', 'backoffice', 'web'], new PresetRegistry(self::PRESETS)->names());
    }

    public function testEveryShippedTemplateExists(): void
    {
        $registry = new PresetRegistry(self::PRESETS);

        foreach ($registry->names() as $name) {
            foreach ($registry->get($name)->bricks as $brick) {
                $templates = array_filter([$brick->template, ...array_map(static fn (Addition $addition): ?string => $addition->template, $brick->additions)]);
                foreach ($templates as $template) {
                    self::assertFileExists(__DIR__.'/../../Resources/templates/'.$template, \sprintf('%s → %s', $name, $brick->name));
                }
            }
        }
    }

    public function testAProjectPresetExtendsRemovesReplacesAndAdds(): void
    {
        $preset = new PresetRegistry(self::PRESETS, ['maison' => [
            'extends' => 'api-platform',
            'remove' => ['fixtures'],
            'options' => ['route_prefix' => '/v2'],
            'bricks' => [
                'manager' => ['enabled' => true, 'template' => 'maison/manager.tpl.php', 'target' => 'src/{module}/Application/{Entity}Manager.php'],
                'handler' => ['template' => 'maison/handler.tpl.php', 'target' => 'src/Handler/{Entity}Handler.php', 'requires' => ['manager']],
            ],
        ]])->get('maison');

        self::assertNull($preset->brick('fixtures'));
        self::assertSame('/v2', $preset->options['route_prefix']);
        self::assertTrue($preset->brick('manager')?->enabled);
        self::assertSame('maison/manager.tpl.php', $preset->brick('manager')->template);
        self::assertSame(['repository'], $preset->brick('manager')->requires, 'What the project does not say is kept.');
        self::assertSame('src/Handler/{Entity}Handler.php', $preset->brick('handler')?->target);
        self::assertNotNull($preset->brick('api_resource'), 'The rest of the parent is kept.');
    }

    public function testACircleOfPresetsIsRefused(): void
    {
        $this->expectException(CrudException::class);
        $this->expectExceptionMessageIsOrContains('in a circle');

        new PresetRegistry(self::PRESETS, ['a' => ['extends' => 'b'], 'b' => ['extends' => 'a']])->get('a');
    }

    public function testABrickRequiringAnUnknownBrickIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('requires "nowhere"');

        new PresetRegistry(self::PRESETS, ['x' => ['extends' => 'web', 'bricks' => ['y' => ['template' => 'y.tpl.php', 'target' => 'src/Y.php', 'requires' => ['nowhere']]]]])->get('x');
    }

    public function testABrickThatDoesNothingIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('writes no file and adds nothing');

        Brick::fromArray('empty', []);
    }

    public function testAnAdditionNamesWhatItNeeds(): void
    {
        $this->expectExceptionMessageIsOrContains('needs class and constants');

        Addition::fromArray(['kind' => 'constant']);
    }
}
