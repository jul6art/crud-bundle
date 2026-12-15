<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Generation\OutputValidator;
use Jul6Art\CrudBundle\Preset\ModeDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OutputValidator::class)]
#[CoversClass(ModeDetector::class)]
final class OutputValidatorTest extends TestCase
{
    public function testWhatDoesNotReadBackIsNamed(): void
    {
        $validator = new OutputValidator();

        self::assertNull($validator->validate('src/A.php', "<?php\nfinal class A {}\n"));
        self::assertNotNull($validator->validate('src/A.php', "<?php\nfinal class A {\n"));
        self::assertNotNull($validator->validate('config/a.yaml', "a: [\n"));
        self::assertNotNull($validator->validate('a.json', '{'));
        self::assertNull($validator->validate('request/a.http', '{{ anything'), 'What no parser reads is not judged.');
    }

    public function testTheModeIsGuessedFromThePackages(): void
    {
        $detect = static fn (string ...$packages): string => new ModeDetector(static fn (string $package): bool => \in_array($package, $packages, true))->detect();

        self::assertSame('backoffice', $detect('jul6art/datatable-bundle', 'jul6art/admin-bundle', 'api-platform/core', 'symfony/twig-bundle'));
        self::assertSame('admin', $detect('easycorp/easyadmin-bundle', 'symfony/twig-bundle'));
        self::assertSame('api-platform', $detect('api-platform/symfony', 'symfony/twig-bundle'));
        self::assertSame('web', $detect('symfony/twig-bundle', 'symfonycasts/tailwind-bundle'));
        self::assertSame('api', $detect('symfony/twig-bundle'));
    }
}
