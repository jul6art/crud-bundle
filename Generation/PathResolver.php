<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * Turns a brick's target pattern into a path, and a path into a class name.
 *
 * The class name is never declared: it follows from the path through the project's own PSR-4
 * autoload (`autoload` and `autoload-dev` of its `composer.json`), so a file moved by a pattern
 * keeps a namespace Composer can load — and a pattern pointing outside every PSR-4 root is refused
 * for a PHP file, rather than written where nothing would ever load it.
 */
final class PathResolver
{
    /** @var array<string, string>|null directory (relative, trailing slash) => namespace prefix */
    private ?array $psr4 = null;

    public function __construct(private readonly Context $context)
    {
    }

    public function projectDir(): string
    {
        return $this->context->projectDir;
    }

    /**
     * @return array<string, string> placeholder => value
     */
    public function placeholders(?string $locale = null): array
    {
        $entity = $this->context->entity;
        $module = $this->context->module;

        $placeholders = [
            '{root}' => $this->context->rootNamespace,
            '{Entity}' => $entity->short,
            '{entity}' => $entity->var,
            '{entity_snake}' => $entity->snake,
            '{entity_kebab}' => $entity->kebab,
            '{ENTITY}' => $entity->upper,
            '{Entities}' => $entity->pluralShort,
            '{entities}' => $entity->plural,
            '{entities_snake}' => $entity->pluralSnake,
            '{entities_kebab}' => $entity->pluralKebab,
            '{Module}' => $module ?? '',
            '{module}' => null === $module ? '' : str_replace('{Module}', $module, $this->context->modulePath),
            '{module_snake}' => null === $module ? '' : strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $module)),
            '{route_prefix}' => rtrim($this->context->option('route_prefix'), '/'),
            '{locale}' => $locale ?? '',
        ];

        // Every scalar option of the preset, `{option.permission_codes}`, itself made concrete — twice, so
        // that an option may name another — and, for a class, its namespace: `{option.permission_codes.namespace}`.
        $options = array_filter($this->context->options, \is_scalar(...));
        for ($pass = 0; $pass < 2; ++$pass) {
            foreach ($options as $name => $value) {
                $concrete = strtr((string) $value, $placeholders);
                $placeholders['{option.'.$name.'}'] = $concrete;
                $position = strrpos($concrete, '\\');
                if (false !== $position) {
                    $placeholders['{option.'.$name.'.namespace}'] = substr($concrete, 0, $position);
                }
            }
        }

        return $placeholders;
    }

    /**
     * A path pattern made concrete: an empty `{module}` takes its separator with it.
     */
    public function path(string $pattern, ?string $locale = null): string
    {
        $path = strtr($pattern, $this->placeholders($locale));
        $path = (string) preg_replace('#/{2,}#', '/', $path);

        return ltrim($path, '/');
    }

    /**
     * A class name pattern made concrete: `{module}` becomes namespace segments.
     */
    public function className(string $pattern): string
    {
        $placeholders = $this->placeholders();
        $placeholders['{module}'] = str_replace('/', '\\', $placeholders['{module}']);
        $class = strtr($pattern, $placeholders);

        return trim((string) preg_replace('#\\\\{2,}#', '\\', $class), '\\');
    }

    /**
     * A value pattern (a constant's name or value, a YAML key) made concrete.
     */
    public function value(string $pattern, ?string $locale = null): string
    {
        return strtr($pattern, $this->placeholders($locale));
    }

    /**
     * Whether a pattern names a per-locale file.
     */
    public function isPerLocale(string $pattern): bool
    {
        return str_contains($pattern, '{locale}');
    }

    /**
     * The class a PHP file declares under the project's PSR-4 autoload.
     *
     * @return class-string
     */
    public function classForPath(string $path): string
    {
        $best = null;
        foreach ($this->psr4() as $directory => $prefix) {
            if (str_starts_with($path, $directory) && (null === $best || \strlen($directory) > \strlen($best))) {
                $best = $directory;
            }
        }

        if (null === $best) {
            throw new CrudException(\sprintf('"%s" is under no PSR-4 directory of composer.json (%s): a class written there could not be loaded.', $path, implode(', ', array_keys($this->psr4())) ?: 'none'));
        }

        $relative = substr($path, \strlen($best), -\strlen('.php'));

        /** @var class-string $class */
        $class = rtrim($this->psr4()[$best], '\\').'\\'.str_replace('/', '\\', $relative);

        return ltrim($class, '\\');
    }

    /**
     * The file a class is written to under the project's PSR-4 autoload, for a class that does
     * not exist yet.
     */
    public function pathForClass(string $class): string
    {
        $best = null;
        foreach ($this->psr4() as $directory => $prefix) {
            $prefix = rtrim($prefix, '\\').'\\';
            if (str_starts_with($class.'\\', $prefix) && (null === $best || \strlen($prefix) > \strlen($this->psr4()[$best]))) {
                $best = $directory;
            }
        }

        if (null === $best) {
            throw new CrudException(\sprintf('No PSR-4 directory of composer.json holds the namespace of "%s".', $class));
        }

        $prefix = rtrim($this->psr4()[$best], '\\').'\\';

        return $best.str_replace('\\', '/', substr($class, \strlen($prefix))).'.php';
    }

    /**
     * @return array<string, string>
     */
    private function psr4(): array
    {
        if (null !== $this->psr4) {
            return $this->psr4;
        }

        $file = $this->context->projectDir.'/composer.json';
        $composer = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $this->psr4 = [];

        foreach (['autoload', 'autoload-dev'] as $section) {
            $autoload = \is_array($composer) ? ($composer[$section] ?? null) : null;
            $map = \is_array($autoload) && \is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [];
            foreach ($map as $prefix => $directories) {
                foreach ((array) $directories as $directory) {
                    if (\is_string($directory) && \is_string($prefix)) {
                        $this->psr4[rtrim($directory, '/').'/'] = $prefix;
                    }
                }
            }
        }

        if ([] === $this->psr4) {
            $this->psr4 = ['src/' => $this->context->rootNamespace.'\\', 'tests/' => $this->context->rootNamespace.'\\Tests\\'];
        }

        return $this->psr4;
    }
}
