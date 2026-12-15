<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Generation\ClassEditor;
use Jul6Art\CrudBundle\Generation\YamlAppender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(YamlAppender::class)]
final class YamlAppenderTest extends TestCase
{
    private const string FILE = "# The flashes — a comment a dump would lose.\nuser.flash.created: Created.\n";

    public function testAKeyIsAppendedAndTheCommentsKept(): void
    {
        [$status, $content] = new YamlAppender()->append(self::FILE, "contact.flash.created: 'Created.'\n");

        self::assertSame(ClassEditor::ADDED, $status);
        self::assertStringStartsWith(self::FILE, $content);
        self::assertStringEndsWith("contact.flash.created: 'Created.'\n", $content);
    }

    public function testKeysThereAlreadyArePresentOrDiffer(): void
    {
        self::assertSame(ClassEditor::PRESENT, new YamlAppender()->append(self::FILE, "user.flash.created: Created.\n")[0]);
        self::assertSame(ClassEditor::DIFFERS, new YamlAppender()->append(self::FILE, "user.flash.created: Made.\n")[0]);
    }

    public function testAMissingFileIsCreated(): void
    {
        self::assertSame([ClassEditor::ADDED, "a: b\n"], new YamlAppender()->append(null, "a: b\n"));
    }
}
