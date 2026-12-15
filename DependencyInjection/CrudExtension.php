<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\DependencyInjection;

use Jul6Art\CrudBundle\Command\CrudDebugCommand;
use Jul6Art\CrudBundle\Command\CrudTemplateCommand;
use Jul6Art\CrudBundle\Command\MakeCrudCommand;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Registers the commands, each with the resolved configuration.
 *
 * Doctrine and Twig are referenced `ignore_on_invalid`: Twig only reads back the Twig a template
 * renders, and a project without it renders none; without Doctrine the command says so instead of
 * the container refusing to compile.
 */
class CrudExtension extends Extension
{
    /**
     * The groups that have a command of their own, `jul6art:make:<group>`: the pro bundle's one
     * maker per brick, kept for what a person asks for most often.
     */
    public const array GROUP_COMMANDS = ['voter', 'datatable', 'form', 'screens', 'api', 'tests', 'fixtures'];

    #[\Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array<string, mixed> $config */
        $config = $this->processConfiguration(new Configuration(), $configs);

        if (false === ($config['enabled'] ?? true)) {
            return;
        }

        // Exposed as a container parameter so `debug:container --parameter` tells the truth.
        $container->setParameter('crud.enabled', true);
        $container->setParameter('crud.config', $config);

        $arguments = [
            '$registry' => new Reference('doctrine', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
            '$twig' => new Reference('twig', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
            '$config' => '%crud.config%',
            '$projectDir' => '%kernel.project_dir%',
            '$enabledLocales' => '%kernel.enabled_locales%',
            '$defaultLocale' => '%kernel.default_locale%',
            '$resources' => new Reference('api_platform.metadata.resource.metadata_collection_factory', ContainerInterface::IGNORE_ON_INVALID_REFERENCE),
        ];

        $container->setDefinition(MakeCrudCommand::class, new Definition(MakeCrudCommand::class))
            ->setArguments([...$arguments, '$group' => null])
            ->addTag('console.command', ['command' => 'jul6art:make:crud', 'description' => 'Generates the CRUD of an entity for the mode of the project']);

        foreach (self::GROUP_COMMANDS as $group) {
            $container->setDefinition('crud.command.make_'.$group, new Definition(MakeCrudCommand::class))
                ->setArguments([...$arguments, '$group' => $group])
                ->addTag('console.command', ['command' => 'jul6art:make:'.$group, 'description' => \sprintf('Generates the "%s" bricks of an entity (jul6art:make:crud --only=%s)', $group, $group)]);
        }

        $container->setDefinition(CrudDebugCommand::class, new Definition(CrudDebugCommand::class))
            ->setArguments(['$config' => '%crud.config%', '$projectDir' => '%kernel.project_dir%'])
            ->addTag('console.command', ['command' => 'jul6art:crud:debug', 'description' => 'Shows a preset as it resolves: each brick, its template and where it writes']);

        $container->setDefinition(CrudTemplateCommand::class, new Definition(CrudTemplateCommand::class))
            ->setArguments(['$config' => '%crud.config%', '$projectDir' => '%kernel.project_dir%'])
            ->addTag('console.command', ['command' => 'jul6art:crud:template', 'description' => 'Copies a template of the bundle into the project, to start from it']);
    }
}
