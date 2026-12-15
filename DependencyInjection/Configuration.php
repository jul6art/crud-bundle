<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * The bundle's configuration tree.
 *
 * Write an `->info()` on every node: it is what `config:dump-reference` shows, and it is the only
 * documentation a reader gets before opening the code.
 *
 * ⚠️ The bundle is a development tool, registered in `dev` only: its configuration goes under
 * `when@dev:`, or the `test` and `prod` containers refuse the `crud` key they have no extension for.
 */
class Configuration implements ConfigurationInterface
{
    #[\Override]
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('crud');

        $treeBuilder->getRootNode()
            ->children()
                ->booleanNode('enabled')
                    ->info('Registers the bundle\'s commands. false leaves it installed and inert.')
                    ->defaultTrue()
                ->end()
                ->scalarNode('mode')
                    ->info('The preset a CRUD is generated with: backoffice, api-platform, web, admin, api, or one of `presets`. Null: guessed from the installed packages, and announced.')
                    ->defaultNull()
                ->end()
                ->scalarNode('root_namespace')
                    ->info('The namespace of the application.')
                    ->defaultValue('App')
                    ->cannotBeEmpty()
                ->end()
                ->enumNode('layout')
                    ->info('flat: src/Controller, src/Entity… modules: src/Modules/<Module>/…, the module asked for or read from the entity\'s namespace.')
                    ->values(['flat', 'modules'])
                    ->defaultValue('flat')
                ->end()
                ->scalarNode('module_path')
                    ->info('What `{module}` becomes in a target pattern, `{Module}` being the module\'s name.')
                    ->defaultValue('Modules/{Module}')
                ->end()
                ->scalarNode('route_prefix')
                    ->info('The prefix of the generated routes. Null: the preset\'s (/admin for screens, /api for the api mode).')
                    ->defaultNull()
                ->end()
                ->scalarNode('tenant')
                    ->info('The relation every row of the business belongs to (organization): set from the account, never by a form, and proven by the tests.')
                    ->defaultNull()
                ->end()
                ->arrayNode('locales')
                    ->info('The locales a translation file is written for. Empty: framework.enabled_locales, else the default locale.')
                    ->scalarPrototype()->end()
                ->end()
                ->scalarNode('templates_dir')
                    ->info('The project\'s templates, looked up before the bundle\'s.')
                    ->defaultValue('crud/templates')
                ->end()
                ->booleanNode('fix_style')
                    ->info('Runs the project\'s php-cs-fixer on the PHP files just written.')
                    ->defaultTrue()
                ->end()
                ->arrayNode('options')
                    ->info('Options laid over the preset\'s, for every run: {permission_codes: App\\Core\\Security\\PermissionCodes}.')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('defaults')
                    ->info('Bricks switched on (true) or off (false) by default in this project: {manager: true}.')
                    ->useAttributeAsKey('brick')
                    ->booleanPrototype()->end()
                ->end()
                ->arrayNode('presets')
                    ->info('The project\'s own presets, written with the keys of the bundle\'s (Resources/presets/*.yaml): extends, remove, options, bricks.')
                    ->useAttributeAsKey('name')
                    ->variablePrototype()->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
