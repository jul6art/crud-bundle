---
name: generate-crud
description: Generates the screens, API, form, access control, translations, fixtures and tests of a Doctrine entity with the jul6art:make:crud command of this project. Use when asked for a CRUD, admin screens, a form, a list, an API, a voter, fixtures or functional tests for an entity, instead of writing those files by hand.
---

# Generate the CRUD of an entity

This project has jul6art/crud-bundle: one command writes what an entity needs, with the conventions of the project. Only the entity and its migration are written first.

## 1. The entity comes first

The command reads the **mapping**: types, lengths, nullability, relations, enums. Write or complete the entity, its validation constraints included, then generate its migration. Do not run the command on an entity whose fields are not decided.

## 2. Read the plan

```shell
bin/console jul6art:make:crud '<Entity>' --dry-run --print --no-interaction
```

Nothing is written. Read the files it would create as you would read code, and check:

- the mode announced (`backoffice`, `api-platform`, `web`, `admin`, `api`) is the one of the project;
- every `signal` line: usually a constraint missing on the entity. Fix the entity, then read the plan again;
- `skipped`: the file exists and is left as it is.

## 3. Narrow it to what was asked

| Need | Command or option |
|---|---|
| one part only | `jul6art:make:voter`, `:form`, `:datatable`, `:screens`, `:api`, `:tests`, `:fixtures` |
| some bricks only | `--only=screens,tests` |
| an optional brick | `--with=manager`, `--with=audit`, `--with=export`… |
| leave a brick out | `--without=fixtures` |

`bin/console jul6art:crud:debug` shows the bricks of the preset. Run the command once more without `--dry-run`.

## 4. Finish by hand

- Paste each **"Snippet to paste"**: the command shows what it cannot add without risk, such as which role holds which permission. A forgotten snippet leaves a screen nobody can open.
- A file that does not follow the conventions of the project: correct the **template**, not the generated file, or the next entity has the same defect. `bin/console jul6art:crud:template <brick>` copies it into the project.
- An entity without a screen or an API, such as a join table, needs no CRUD.

## Check

Run the quality gate of the project, generated tests included. Then tell the user what was generated, by which command, which snippets were pasted, and what was changed after.
