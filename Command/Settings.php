<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Command;

use Jul6Art\CrudBundle\Generation\TemplateLocator;
use Jul6Art\CrudBundle\Preset\Definition;
use Jul6Art\CrudBundle\Preset\PresetRegistry;

/**
 * The resolved configuration of the bundle, and what the commands build from it.
 */
final readonly class Settings
{
    public const string BUNDLE_DIR = __DIR__.'/..';

    public string $mode;
    public string $rootNamespace;
    public string $layout;
    public string $modulePath;
    public ?string $routePrefix;
    public ?string $tenant;
    public string $templatesDir;
    public bool $fixStyle;

    /** @var list<string> */
    public array $locales;

    /** @var array<string, bool> */
    public array $defaults;

    /** @var array<string, string> */
    public array $options;

    /** @var array<string, array<string, mixed>> */
    public array $presets;

    /**
     * @param array<string, mixed> $config the processed `crud` configuration
     */
    public function __construct(array $config, public string $projectDir)
    {
        $string = static fn (string $key, ?string $default = null): ?string => isset($config[$key]) && \is_scalar($config[$key]) ? (string) $config[$key] : $default;

        $this->mode = (string) $string('mode', '');
        $this->rootNamespace = trim((string) $string('root_namespace', 'App'), '\\');
        $this->layout = (string) $string('layout', 'flat');
        $this->modulePath = (string) $string('module_path', 'Modules/{Module}');
        $this->routePrefix = $string('route_prefix');
        $this->tenant = $string('tenant');
        $this->templatesDir = (string) $string('templates_dir', 'crud/templates');
        $this->fixStyle = (bool) ($config['fix_style'] ?? true);
        $this->locales = array_values(array_map(strval(...), array_filter((array) ($config['locales'] ?? []), \is_string(...))));

        $defaults = [];
        foreach ((array) ($config['defaults'] ?? []) as $brick => $enabled) {
            $defaults[(string) $brick] = (bool) $enabled;
        }
        $this->defaults = $defaults;

        $options = [];
        foreach ((array) ($config['options'] ?? []) as $name => $value) {
            $options[(string) $name] = \is_scalar($value) ? (string) $value : '';
        }
        $this->options = $options;

        $presets = [];
        foreach ((array) ($config['presets'] ?? []) as $name => $definition) {
            $presets[(string) $name] = Definition::map($definition);
        }
        $this->presets = $presets;
    }

    public function registry(): PresetRegistry
    {
        return new PresetRegistry(self::BUNDLE_DIR.'/Resources/presets', $this->presets);
    }

    public function templates(): TemplateLocator
    {
        $directory = str_starts_with($this->templatesDir, '/') ? $this->templatesDir : $this->projectDir.'/'.$this->templatesDir;

        return new TemplateLocator($directory, self::BUNDLE_DIR.'/Resources/templates');
    }
}
