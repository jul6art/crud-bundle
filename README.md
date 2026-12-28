<p align="center">
    <a href="https://devinthehood.com/"><img src="https://github.com/jul6art/symfony-skeleton-generator/blob/master/public/img/logo.png?raw=true" alt="logo dev in the hood" width="400"></a>
</p>

CRUD bundle
===========

<p align="left">
    <a href="https://opensource.org/licenses/MIT" target="_blank"><img src="https://img.shields.io/badge/License-MIT-yellow.svg" alt="License"></a>
    <img src="https://img.shields.io/static/v1?label=stable&message=v1&color=0ea5e9" alt="Version">
</p>

Generates the CRUD of a Doctrine entity — controller, form, screens, API, voter, translations,
fixtures and tests — for each mode of the in-house Symfony skeleton
([symfony-skeleton-generator](https://github.com/jul6art/symfony-skeleton-generator)), from presets
and templates a project can replace, move or extend.

It reads the entity's **mapping** (types, lengths, nullability, relations, enums, traits) and writes
what the **mode** of the project asks for. For the in-house back office, that is the five surfaces of
a datatable, the form, the screens, the permission codes, the menu entry, the words of the screens,
the fixtures and the tests. A file that exists is never overwritten; what cannot be added to a file
without risk is shown to paste instead.

Requirements
------------

- PHP ^8.6
- Symfony ^7.4 || ^8.0
- Doctrine ORM ^3.5

Installation
------------

A development tool: require it in `require-dev`, and Flex registers it for `dev` and `test` only.

```shell
composer require --dev jul6art/crud-bundle
```

Its configuration goes under `when@dev:` — the bundle is not loaded in `prod`, and a `crud:` key
there would be refused:

```yaml
# config/packages/crud.yaml — the skeleton generator writes it at a project's birth
when@dev:
    crud:
        mode: backoffice        # backoffice | api-platform | web | admin | api | a preset of yours
```

Usage
-----

```shell
bin/console jul6art:make:crud Contact
```

The command reads `App\Entity\Contact`, shows **the plan** — every file it creates, keeps, adds to,
every snippet to paste and every signal — asks, then writes. Without an argument it asks for the
entity, completing its name.

```
backoffice · App\Entity\Contact · 14 field(s) read

  created   src/DataTable/ContactDataTableConfigProvider.php
  created   src/Controller/Admin/ContactController.php
  created   src/Form/ContactType.php
  created   templates/admin/contact/index.html.twig
  …
  added     src/Security/PermissionCodes.php   4 constant(s)
  added     src/Entity/Contact.php             7 attribute(s)
  added     translations/messages.fr.yaml      YAML keys
  skipped   src/Repository/ContactRepository.php   exists
  signal    src/Entity/Contact.php             Contact::$phone: length 30 without Length(max: 30)

Snippet to paste · src/Security/DefaultRolePermissions.php
…
```

| Option | |
| --- | --- |
| `--mode=` | the preset; else `crud.mode`; else guessed from the installed packages, and announced |
| `--only=a,b` | only these bricks or groups (`screens`, `api`, `tests`…) |
| `--with=a,b` | switch on optional bricks: `manager`, `factory`, `event`, `entity_listener`, `event_listener`, `export`, `mercure`, `audit`, `voter` |
| `--without=a,b`, `--no-<brick>` | switch bricks or groups off |
| `--module=Crm` | write into `src/Modules/Crm/…` (`layout: modules`); read from the entity's namespace when left out |
| `--route-prefix=` | the prefix of the routes (`/admin` by default, `/api` in the api modes) |
| `--tenant=organization` | the relation to the tenant: set from the account, never by a form |
| `--autocomplete=company` | relations served by ui-bundle's `AutocompleteEntityType` |
| `--locales=fr,en` | the locales of the translation files; else `framework.enabled_locales` |
| `--dry-run` | the plan only, nothing written |
| `--print` | also show what each file would contain |

`jul6art:make:voter`, `:datatable`, `:form`, `:screens`, `:api`, `:tests` and `:fixtures` run the
same command limited to one group. `jul6art:crud:debug` shows a preset as it resolves;
`jul6art:crud:template <brick>` copies a template of the bundle into the project.

### What each mode writes

| Brick | backoffice | api-platform | web | admin | api |
| --- | --- | --- | --- | --- | --- |
| Permission codes (added to `PermissionCodes`) | written | | | | |
| Role defaults | snippet | | | | |
| Voter and its unit test | option | written | written | written | written |
| Repository (when the mapping names none) | written | written | written | written | written |
| Manager, factory, entity listener, event, event listener | option | option | option | option | option |
| `#[ApiResource]` and its `#[QueryParameter]` filters | written (the list) | written (five operations) | | | |
| Serialization groups (`config/serializer/`) | written | written | | | written |
| Datatable provider | written | | | | |
| The table under the skeleton's sort and date guards | snippet | | | | |
| Controller | written | | written | EasyAdmin CRUD | one invokable per action |
| Form type / input DTO | written | | written | | written |
| Templates (list, record, creation, edition) | written | | written | | |
| Menu entry | written (a provider) | | snippet | snippet | |
| Translations, one file per locale | written | | written | written | |
| Flash messages (appended to `messages`) | written | | written | | |
| CSV export (dataflow-bundle) | option | | | | |
| Mercure (`#[BroadcastableEntity]`) | option | | | | |
| Audit (`#[Auditable]`) | option | option | option | option | option |
| Fixtures, from a seeded generator | written | written | written | written | written |
| Functional tests, each route both ways | written | written | written | written | written |
| `request/<entity>.http` | | written | | | written |

An option whose package is missing (`export` without dataflow-bundle, `audit` without
audit-bundle…) is left out, and the plan says so.

What it guarantees
------------------

- **Nothing is overwritten.** A file that exists is skipped and named; running the command again
  completes a CRUD.
- **Additions, never rewrites.** A constant, an attribute, a trait, an interface is added through
  the class's syntax tree and printed back with php-parser's format-preserving printer — the
  technique of MakerBundle's `make:entity` —, so every byte it does not touch stays as it was. A YAML
  key is appended as text, comments kept. A member of the same name that differs is left alone and
  shown "to align".
- **Snippets for the rest.** What cannot be added without risk — a method body, a policy such as
  which role holds which permission — is shown to paste, never written.
- **Everything reads back before anything is written.** Every rendered file is parsed — PHP by
  php-parser, Twig by the application's environment, YAML and JSON by their parsers —, and one that
  does not read stops the whole run: no file is half-generated.
- **The project's style.** The PHP files written go through the project's own Rector and
  php-cs-fixer (`fix_style: true`).
- **No resource published twice.** Before adding an `#[ApiResource]`, the command asks API Platform
  whether the entity is exposed already — by an attribute, YAML, XML or a resource of its own — and
  leaves it as it is if so, saying which routes and filters the screens expect.
- **The mapping read back.** A `NOT NULL` column without `NotBlank` or `NotNull`, a `length` without
  `Length(max:)`, a choice rendered as a native `<select>` where the mode expects Select2: each is
  signalled.

### Proven on the skeleton

The templates are proven where they matter, in projects of the skeleton: for each mode, a project
generated by `symfony-skeleton-generator`, two entities holding every kind of field (strings, an
e-mail, a phone, text, an integer, an amount in cents, a boolean, a date, an enum, a required
relation, soft deletion, timestamps), the command, then the project's whole gate — `make qa`:
php-cs-fixer, Rector, twigcs, PHPStan level 8 and PHPUnit. Measured on 2026-12-15, every gate green
with no edit of a generated file. The generated tests need a database, as a developer's machine has
one: the four modes whose skeleton has none in `test` were given SQLite in `.env.test.local`
(`DATABASE_URL="sqlite:///%kernel.project_dir%/var/test.db"`); the back office runs on in-memory
SQLite already.

| Mode | Tests after generation |
| --- | --- |
| backoffice | 152 (126 of the skeleton) — 155 with every option, 164 with the guard lines pasted |
| api-platform | 36 |
| web | 45 |
| admin | 36 |
| api | 35 |

The bundle's own suite renders every brick of every preset for such an entity and parses the
result (`Tests/Functional/MakeCrudCommandTest.php`).

Coding agents
-------------

The bundle carries a skill, `generate-crud`: it tells an agent to read the plan with `--dry-run --print` first, to paste
the snippets, and to correct the template rather than the generated file. In a project that has
[Symfony AI Mate](https://symfony.com/doc/current/ai/components/mate.html), one command installs it for Claude Code and the
agents that read `.agents/skills`:

```shell
vendor/bin/mate discover && vendor/bin/mate skills:install
```

Without Mate, copy `vendor/jul6art/crud-bundle/Resources/skills/generate-crud` into `.claude/skills/`.

Your own templates and layouts
------------------------------

The five modes are not hard-coded: each is a **preset**, a YAML file of `Resources/presets/` listing
its **bricks**, and a brick is a template, a target path pattern and what it adds elsewhere. A
project uses the same keys to replace a template, move a file, add a brick or write its own preset —
without forking the bundle:

```yaml
when@dev:
    crud:
        mode: maison
        presets:
            maison:
                extends: api-platform
                bricks:
                    manager:
                        enabled: true
                        template: maison/manager.tpl.php        # crud/templates/maison/manager.tpl.php
                        target: 'src/{module}/Application/{Entity}Manager.php'
```

**[docs/templates.md](docs/templates.md)** is the reference — the variables a template receives,
the path placeholders, the kinds of additions, the preset keys — with three complete examples: a
manager on your own base class, the handler of a "repository, manager, handler" layout as a brick of
your own, and a layered layout (Domain, Application, Infrastructure) as a whole preset. Each example
is a test of the bundle.

Configuration
-------------

```yaml
when@dev:
    crud:
        mode: ~                 # the preset; null: guessed from the packages, and announced
        root_namespace: App
        layout: flat            # flat | modules
        module_path: 'Modules/{Module}'   # what {module} becomes
        route_prefix: ~         # null: the preset's
        tenant: ~               # organization
        locales: []             # empty: framework.enabled_locales
        templates_dir: crud/templates
        fix_style: true         # the project's Rector and php-cs-fixer on the files written
        options: {}             # laid over the preset's: test_database, user_class, account_ready, permission_codes, role_defaults
        defaults: {}            # {manager: true}: bricks on or off by default in this project
        presets: {}             # your own presets
```

Quality assurance
-----------------

```shell
composer qa            # cs-check + rector-check + twigcs + phpstan (level max) + phpunit
```

Run `composer qa`, not the single tool you have in mind: the CI's "Coding standards" job runs
Rector and twigcs too, and its `lowest deps` job installs the minimum of every constraint —
which is where this ecosystem has repeatedly found what a local run could not.

A change to a template is proven in a project of its mode, as above: generate it, require the bundle
through a `path` repository, generate an entity, run `make qa`.

License
-------

The CRUD bundle is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

&copy; 2027 [Jul6Art](https://devinthehood.com/)
