<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Support;

use Symfony\Component\Filesystem\Filesystem;

/**
 * A throwaway project the commands write into: a composer.json with its PSR-4 roots, the fixture
 * entities where that autoload puts them, the permission catalogue and the messages a preset adds
 * to. Never the bundle's own directory.
 */
final readonly class Sandbox
{
    public string $dir;

    public function __construct()
    {
        $this->dir = sys_get_temp_dir().'/jul6art-crud-sandbox-'.bin2hex(random_bytes(4));
        $filesystem = new Filesystem();

        $filesystem->dumpFile($this->dir.'/composer.json', json_encode(['autoload' => ['psr-4' => [
            'App\\' => 'src/',
            'Jul6Art\\CrudBundle\\Tests\\Fixtures\\' => 'fixtures/',
        ]], 'autoload-dev' => ['psr-4' => ['App\\Tests\\' => 'tests/']]], \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR));
        $filesystem->mirror(__DIR__.'/../Fixtures/Entity', $this->dir.'/fixtures/Entity');
        $filesystem->mirror(__DIR__.'/../Fixtures/Enum', $this->dir.'/fixtures/Enum');
        $filesystem->dumpFile($this->dir.'/src/Security/PermissionCodes.php', "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Security;\n\nfinal class PermissionCodes\n{\n    public const string USER_READ = 'user:read';\n}\n");
        $filesystem->dumpFile($this->dir.'/translations/messages.fr.yaml', "# Les messages.\nflash.csrf: Jeton invalide.\n");
    }

    public function read(string $path): string
    {
        return (string) file_get_contents($this->dir.'/'.$path);
    }

    public function has(string $path): bool
    {
        return is_file($this->dir.'/'.$path);
    }

    public function remove(): void
    {
        new Filesystem()->remove($this->dir);
    }
}
