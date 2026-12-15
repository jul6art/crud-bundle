Your own templates and layouts
==============================

The bundle generates nothing it does not read from a **preset**, and the five modes of the skeleton
are presets written with the very keys described here (`Resources/presets/*.yaml`). Whatever they
do, a project can do: replace a template, move a file, switch a brick on or off, add a brick, or
write a preset of its own — by configuration, without forking the bundle.

- [Vocabulary](#vocabulary)
- [Where a template is found](#where-a-template-is-found)
- [The preset keys](#the-preset-keys)
- [Path placeholders](#path-placeholders)
- [What a template receives](#what-a-template-receives)
- [Additions](#additions)
- [Tools](#tools)
- [Writing a template: the traps](#writing-a-template-the-traps)
- [Example 1 — a manager on your own base class](#example-1--a-manager-on-your-own-base-class)
- [Example 2 — a handler, as a brick of your own](#example-2--a-handler-as-a-brick-of-your-own)
- [Example 3 — a layered layout, as a whole preset](#example-3--a-layered-layout-as-a-whole-preset)

Each example below is a test of the bundle (`Tests/Functional/DocumentationExamplesTest.php`): its
blocks marked `file=` are written into a throwaway project, the command runs, and what it renders
must read back. A page that lies does not pass the gate.

Vocabulary
----------

| Word | What it is |
| --- | --- |
| **preset** | a mode: the ordered bricks of a CRUD and the defaults of its options |
| **brick** | one piece: a template rendered to a target path, and what it adds to files it does not own |
| **template** | a `.tpl.php` file: plain PHP, as MakerBundle's skeletons are |
| **target** | the path pattern a brick writes to, relative to the project |
| **addition** | what a brick adds to a file another wrote: a constant, an attribute, a trait, an interface, YAML keys — or a snippet to paste |

Templates are PHP rather than Twig because they write PHP, Twig and YAML: a Twig template writing
Twig would escape every `{{`, a PHP template writes all three as they read.

Where a template is found
-------------------------

In `crud.templates_dir` (`crud/templates` by default, at the project's root) first, then in the
bundle's `Resources/templates`. That order is the whole override mechanism:

- **To change a template of the bundle**, give your file its path: `crud/templates/common/manager.tpl.php`
  replaces the bundle's `common/manager.tpl.php` in every preset that uses it.
  `bin/console jul6art:crud:template manager` copies it there for you, with the templates of its
  additions.
- **To use a template of yours for one brick only**, give it another path and name it in the brick
  (`template: maison/manager.tpl.php`).

The templates live outside `templates/`, which the application serves: generation templates and
screen templates are different things.

The preset keys
---------------

```yaml
when@dev:
    crud:
        mode: maison                    # the preset the command uses
        presets:
            maison:
                extends: api-platform   # start from a preset (the bundle's or yours)
                description: Our API    # shown by jul6art:crud:debug
                abstract: false         # true: only extended, never chosen
                remove: [fixtures]      # bricks of the parent left out
                options:                # defaults the command line overrides
                    route_prefix: /v2
                bricks:
                    manager:            # a brick of the parent: only the keys given change
                        enabled: true
                    handler:            # a new brick
                        template: maison/handler.tpl.php
                        target: 'src/{module}/Handler/{Entity}Handler.php'
                        group: data     # --only=data, jul6art:make:<group>
                        requires: [manager]
                        packages: []    # Composer packages it needs: left out, and said, without them
                        enabled: true   # false: an option, switched on by --with=handler
                        description: …
                        additions: []   # see Additions
```

A brick has a template **and** a target, or neither — then it has additions. A brick that writes
nothing and adds nothing is refused, as is a brick requiring a brick the preset does not have, an
unknown preset, or presets extending each other in a circle.

`requires` says which bricks a template names (`$classes->fqcn('manager')`): a brick whose required
brick is neither generated in this run nor already written is left out — quietly when the required
brick is an option nobody asked for, with a signal otherwise.

`crud.defaults` switches bricks on or off for every run of the project (`{manager: true}`), and
`--with`, `--without`, `--only` for one run. `crud.options` lays options over the preset's for every
run:

| Option | Modes | Default | What it is |
| --- | --- | --- | --- |
| `test_database` | all | `{root}\Tests\Support\TestDatabase` | the project's reset of its test database: the generated tests call its `reset($entityManager)` when the class exists, and lay the schema through SchemaTool otherwise |
| `permission_codes` | backoffice | `{root}\Security\PermissionCodes` | the class the new codes are added to |
| `role_defaults` | backoffice | `{option.permission_codes.namespace}\DefaultRolePermissions` | the table of roles the role snippet is shown for |
| `user_class` | all | `Jul6Art\AuthBundle\Entity\User`; backoffice: `{root}\Entity\User` | the account the generated tests sign in with: auth-bundle's through its UserFactory, any other class with the setters it has |
| `account_ready` | all | `{root}\Tests\Support\Accounts` | what makes an account ready to reach a screen (a second factor, a confirmed e-mail): the generated tests call its static `ready($account)` last, when it takes that account alone |

```yaml
when@dev:
    crud:
        mode: backoffice
        options:
            permission_codes: 'App\Core\Security\PermissionCodes'
            user_class: 'App\Modules\User\Entity\User'
```

With a tenant (`crud.tenant`), the rows the fixtures write take one of the tenants the project's own
fixtures loaded, and the generated tests put every row they build, and the account they sign in
with, in one tenant of their own: a tenant filter would hide the rows otherwise.

Path placeholders
-----------------

| Placeholder | For `DealStage`, module `Crm` |
| --- | --- |
| `{Entity}` | `DealStage` |
| `{entity}` | `dealStage` |
| `{entity_snake}` | `deal_stage` |
| `{entity_kebab}` | `deal-stage` |
| `{ENTITY}` | `DEAL_STAGE` |
| `{Entities}`, `{entities}`, `{entities_snake}`, `{entities_kebab}` | `DealStages`, `dealStages`, `deal_stages`, `deal-stages` |
| `{module}` | `Modules/Crm` (`crud.module_path`); empty in a flat layout, and its separator goes with it |
| `{Module}`, `{module_snake}` | `Crm`, `crm` |
| `{route_prefix}` | `/admin`, or `--route-prefix` |
| `{locale}` | each locale in turn: the brick writes one file per locale |
| `{root}` | the root namespace (`App`), in class names |
| `{option.NAME}` | an option of the preset, itself made concrete: `{option.permission_codes}`; an option may name another |
| `{option.NAME.namespace}` | the namespace of an option that names a class: `App\Core\Security` |

A PHP target needs no namespace: it follows from the path through the PSR-4 roots of the project's
`composer.json` (`autoload` and `autoload-dev`). A PHP target outside every root is refused — a
class written there could not be loaded.

What a template receives
------------------------

| Variable | What it holds |
| --- | --- |
| `$entity` | the entity: `class`, `short`, `var`, `snake`, `kebab`, `upper`, `plural`, `pluralShort`, `pluralSnake`, `pluralKebab`, `namespace`, `identifier`, `fields`, `repositoryClass`, and `field()`, `editableFields()`, `listFields()`, `searchFields()`, `sortFields()`, `dateFields()`, `choiceFields()`, `relations()`, `uniqueFields()`, `display()`, `tenant()`, `hasTrait()`, `isSoftDeletable()`, `isTimestampable()`, `setter()`, `getter()` |
| a field | `name`, `kind` (`string`, `email`, `url`, `phone`, `text`, `integer`, `money`, `decimal`, `float`, `boolean`, `date`, `datetime`, `time`, `enum`, `json`, `uuid`, `relation`, `collection`, `other`), `type`, `phpType`, `nullable`, `length`, `unique`, `enum`, `target`, `isCollection`, `owning`, `generated`, `tenant`, and `isEditable()`, `isRequired()`, `isSortable()`, `isSearchable()`, `isListed()`, `isRelation()`, `isDate()`, `isText()`, `targetShort()`, `targetDisplay()`, `isTargetResource()` |
| `$classes` | the class of every brick, where the layout puts it: `fqcn('repository')`, `short('voter')`, `namespace('form')`, `has('factory')`; `entity` is always there, `repository` is the one the mapping names |
| `$uses` | the `use` lines of this file: `$uses->of(A::class, B::class, …)` prints them sorted, once each, leaving out this file's namespace and global classes; `null` arguments are ignored |
| `$namespace`, `$class_name` | the namespace and the short class name, from the target path |
| `$bricks` | the bricks of this run: `$bricks->has('export')` |
| `$targets` | where every brick of the preset writes: `$targets['screen_index']` |
| `$options` | `route_prefix`, `tenant`, `autocomplete` and the preset's options |
| `$codes` | the class of the permission codes: `['fqcn' => …, 'short' => …, 'twig' => …]` (`twig`: backslashes doubled, for `constant()`) |
| `$route` | `['path' => '/admin/deal-stages', 'name' => 'admin_deal_stage']` |
| `$str` | naming: `asClassName()`, `asCamelCase()`, `asSnakeCase()`, `asKebabCase()`, `asConstant()`, `pluralize()`, `singularize()`, `asHumanWords()` |
| `$samples` | invented values as PHP code: `drawn($field, $label)` for fixtures (`$random`, `$i`), `fixed()`, `submitted()` (a form), `json()` (an API body) |
| `$display` | how a field reads in Twig: `value($field, 'row', 'domain')`, `shown($fields, $identifier)` |
| `$rows` | test helpers that build a row: `canBuild($entity)`, `methods($entity)`, `classes($entity)`, `tenantModel($entity)` |
| `$account` | the account the tests sign in with (`user_class`): `class`, `short`, `factory()`, `role('admin')` (`User::ROLE_ADMIN` or `'ROLE_ADMIN'`), `ready` (the class of `account_ready`, or null), `tenantSetter($entity, $canBuild)`, `create('$user', $email, $roles, $tenantSetter)` |
| `$models` | other entities' models: `$models->of(Company::class)` |
| `$mode`, `$module`, `$root`, `$locale`, `$locales`, `$target` | the preset's name, the module, the root namespace, the locale of a per-locale file, every locale, the path written |

Additions
---------

An addition targets a file another wrote. It **never rewrites**: a member that is there already is
"present"; one of the same name that differs is left alone and shown "to align", with what would
have been added.

| `kind` | Keys | What it does |
| --- | --- | --- |
| `constant` | `class`, `constants: {NAME: value}` | adds `public const string NAME = 'value';` to the class |
| `attribute` | `class`, `template` | adds the attributes the template renders — after the `use` lines they need — to the class; a repeatable attribute may come again with other arguments |
| `trait` | `class`, `name` | uses a trait |
| `interface` | `class`, `name` | implements an interface |
| `yaml` | `file`, `template` | appends the keys the template renders to a YAML file (`{locale}` allowed), its comments kept; keys there already are compared |
| `snippet` | `template`, `label` | renders the template and shows it to paste, under `label`: a path pattern, or `class:<pattern>` for the file the class lives in |

`class` is `entity`, `brick:<name>` (the class a brick writes, in this run or before), or a class
name pattern such as `{option.permission_codes}`. Names and values take the path placeholders.

An `attribute` addition marked `unless_resource: true` is left out when API Platform already exposes
the class, by whatever means: the `#[ApiResource]` of the back office and API Platform modes are, so
that an entity exposed another way is never published twice.

Tools
-----

```shell
bin/console jul6art:crud:debug [preset]          # each brick: default, template (project or bundle), target, requires, additions
bin/console jul6art:crud:template <brick>        # copy its templates from the bundle into crud/templates
bin/console jul6art:make:crud Contact --only=manager --dry-run --print   # what your template renders, nothing written
```

Every rendered file is read back before anything is written — PHP by php-parser, Twig by the
application's environment, YAML and JSON by their parsers — and the message names the template and
the line: a template that renders invalid code stops the run, it never leaves half a CRUD.

Writing a template: the traps
-----------------------------

- **The opening tag is printed, not written:** `<?php echo "<?php\n"; ?>` as the first line.
- **PHP eats the newline after `?>`.** A line that ends with a tag loses its line break: write
  `<?= "\n" ?>` after it (`class <?= $class_name ?><?= "\n" ?>`), or end the line with text.
- **One `$uses->of()` per file**, where the `use` block goes, naming every class the file uses.
- **The project's style is applied after writing** (its Rector, then its php-cs-fixer), but its
  PHPStan is not: a template must be right, not only formatted. PHPStan refuses a trait nobody uses,
  a method returning a nullable value where it promises none, a `$random` declared and never read.
- **A brick naming another's class requires it** (`requires: [manager]`), or it renders with a class
  that may not exist.
- **Test what you change** where it runs: in a project of the mode, `--dry-run --print` first, then
  the project's whole gate after writing.

Example 1 — a manager on your own base class
--------------------------------------------

The bundle's manager extends core-bundle's `AbstractManager`. A project with a base class of its own
keeps the brick, moves the file and gives it another template.

```yaml file=config/packages/crud.yaml
when@dev:
    crud:
        mode: maison
        presets:
            maison:
                extends: web
                bricks:
                    manager:
                        enabled: true
                        template: maison/manager.tpl.php
                        target: 'src/{module}/Application/{Entity}Manager.php'
```

```php file=crud/templates/maison/manager.tpl.php
<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('repository'), $entity->class, 'Acme\Core\BaseManager') ?>

/**
 * @extends BaseManager<<?= $entity->short ?>>
 */
final class <?= $class_name ?> extends BaseManager
{
    public function __construct(
        private readonly <?= $classes->short('repository') ?> $<?= $entity->var ?>Repository,
    ) {
    }
<?php foreach ($entity->uniqueFields() as $field): ?>

    public function findOneBy<?= $str->asClassName($field->name) ?>(<?= $field->phpType ?> $<?= $field->name ?>): ?<?= $entity->short ?><?= "\n" ?>
    {
        return $this-><?= $entity->var ?>Repository->findOneBy(['<?= $field->name ?>' => $<?= $field->name ?>]);
    }
<?php endforeach; ?>
}
```

`bin/console jul6art:make:crud Contact` now writes `src/Application/ContactManager.php` — with a
`findOneByEmail()` for the unique `email` column — and the rest of the web mode as usual.

Example 2 — a handler, as a brick of your own
---------------------------------------------

A "repository, manager, handler" layout: the handler holds what a screen does with a row and talks
to the manager. The brick is new, requires the manager, adds a constant to the project's event
catalogue and shows the service definition to paste.

```yaml file=config/packages/crud.yaml
when@dev:
    crud:
        mode: maison
        presets:
            maison:
                extends: backoffice
                bricks:
                    manager:
                        enabled: true
                    handler:
                        group: data
                        template: maison/handler.tpl.php
                        target: 'src/{module}/Handler/{Entity}Handler.php'
                        requires: [manager]
                        additions:
                            - kind: constant
                              class: '{root}\Security\PermissionCodes'
                              constants:
                                  '{ENTITY}_HANDLE': '{entity_snake}:handle'
                            - kind: snippet
                              label: config/services.yaml
                              template: maison/handler_service.tpl.php
```

```php file=crud/templates/maison/handler.tpl.php
<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('manager'), $entity->class) ?>

/**
 * What the screens do with a <?= $entity->short ?>, through its manager.
 */
final readonly class <?= $class_name ?><?= "\n" ?>
{
    public function __construct(private <?= $classes->short('manager') ?> $<?= $entity->var ?>Manager)
    {
    }

    public function save(<?= $entity->short ?> $<?= $entity->var ?>): void
    {
        $this-><?= $entity->var ?>Manager->save($<?= $entity->var ?>);
    }
}
```

```php file=crud/templates/maison/handler_service.tpl.php
# Nothing to declare when src/ is autowired; otherwise:
<?= $classes->fqcn('handler') ?>:
    arguments: ['@<?= $classes->fqcn('manager') ?>']
```

`jul6art:make:crud Contact` writes `src/Manager/ContactManager.php` and
`src/Handler/ContactHandler.php`, adds `CONTACT_HANDLE` to `PermissionCodes`, and shows the service
snippet — next to the whole back office.

Example 3 — a layered layout, as a whole preset
-----------------------------------------------

Domain, Application, Infrastructure: the entity stays where it is, the classes around it move, and
the manager becomes an application service of the project's own shape. A preset extending
`api-platform` does it in a few lines; the fixtures are left out.

```yaml file=config/packages/crud.yaml
when@dev:
    crud:
        mode: layered
        presets:
            layered:
                extends: api-platform
                description: Domain, Application, Infrastructure
                remove: [fixtures]
                bricks:
                    repository:
                        target: 'src/{module}/Infrastructure/Doctrine/{Entity}Repository.php'
                    voter:
                        target: 'src/{module}/Infrastructure/Security/{Entity}Voter.php'
                    manager:
                        enabled: true
                        template: layered/service.tpl.php
                        target: 'src/{module}/Application/{Entity}Service.php'
```

```php file=crud/templates/layered/service.tpl.php
<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($classes->fqcn('repository'), $entity->class) ?>

/**
 * The application's use cases of <?= $entity->short ?>: the only door to its repository.
 */
final readonly class <?= $class_name ?><?= "\n" ?>
{
    public function __construct(private <?= $classes->short('repository') ?> $repository)
    {
    }

    public function get(int $id): ?<?= $entity->short ?><?= "\n" ?>
    {
        return $this->repository->find($id);
    }
}
```

The voter, its test and the API resource follow the voter to `Infrastructure/Security` — every
template names it through `$classes`, never by a path of its own.
