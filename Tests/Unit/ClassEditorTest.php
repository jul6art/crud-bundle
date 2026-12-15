<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Generation\ClassEditor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassEditor::class)]
final class ClassEditorTest extends TestCase
{
    private const string CODE = <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace App\Security;

        use App\Other\Thing;

        /**
         * Hand-written: every byte of it must survive.
         */
        final class PermissionCodes
        {
            // ── Accounts ─────
            public const string USER_READ   = 'user:read';

            public function keep(): Thing    { return new Thing(); }
        }
        PHP;

    public function testAConstantIsAddedAndEverythingElseKeptByteForByte(): void
    {
        $editor = new ClassEditor(self::CODE);

        self::assertSame(ClassEditor::ADDED, $editor->addConstant('CONTACT_READ', 'contact:read'));
        $code = $editor->code();

        self::assertStringContainsString("public const string CONTACT_READ = 'contact:read';", $code);
        self::assertStringContainsString("    public const string USER_READ   = 'user:read';", $code, 'The alignment of the hand-written line is kept.');
        self::assertStringContainsString('public function keep(): Thing    { return new Thing(); }', $code);
        self::assertStringContainsString('* Hand-written: every byte of it must survive.', $code);
    }

    public function testAConstantThereAlreadyIsPresentOrDiffers(): void
    {
        $editor = new ClassEditor(self::CODE);

        self::assertSame(ClassEditor::PRESENT, $editor->addConstant('USER_READ', 'user:read'));
        self::assertSame(ClassEditor::DIFFERS, $editor->addConstant('USER_READ', 'user:list'));
        self::assertSame(self::CODE, $editor->code(), 'Nothing added, nothing printed.');
    }

    public function testAttributesComeWithTheirUseLinesAndRepeatOnlyWhenRepeatable(): void
    {
        $editor = new ClassEditor(self::CODE);

        $results = $editor->addAttributes("use App\\Attribute\\Marker;\n\n#[Marker('a')]\n#[Marker('a')]", []);
        $code = $editor->code();

        self::assertSame(ClassEditor::PRESENT, array_first($results), 'The second, identical, finds the first.');
        self::assertStringContainsString('use App\Attribute\Marker;', $code);
        self::assertSame(1, substr_count($code, "#[Marker('a')]"));

        // A non-repeatable attribute (the class does not exist, so nothing says it repeats) differs.
        $again = new ClassEditor($code);
        self::assertSame([ClassEditor::DIFFERS], array_values($again->addAttributes("#[Marker('b')]", [])));
    }

    public function testATraitAndAnInterfaceAreAddedOnce(): void
    {
        $editor = new ClassEditor(self::CODE);

        self::assertSame(ClassEditor::ADDED, $editor->addTrait('App\Traits\Audited'));
        self::assertSame(ClassEditor::PRESENT, $editor->addTrait('App\Traits\Audited'));
        self::assertSame(ClassEditor::ADDED, $editor->addInterface('App\Contract\Catalogue'));
        self::assertSame(ClassEditor::PRESENT, $editor->addInterface('App\Contract\Catalogue'));

        $code = $editor->code();
        self::assertStringContainsString('use App\Traits\Audited;', $code);
        self::assertStringContainsString('implements Catalogue', $code);
    }
}
