<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Doctrine\ORM\EntityManagerInterface;
use Jul6Art\CrudBundle\Model\EntityModel;
use Jul6Art\CrudBundle\Model\FieldModel;
use Jul6Art\CrudBundle\Model\ModelCatalog;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Writes the test helpers that build a row — `$rows` in a template.
 *
 * `create<Entity>(int $variant = 1)` sets every required field the entity has a setter for, with
 * the values the fixtures draw ({@see SampleValues::drawn()}, seeded by the variant: two variants,
 * two distinct rows, so unique columns hold), and builds the required relations the same way, one
 * level deep.
 *
 * The tenant is the exception: every row of a test belongs to ONE tenant, `tenant()`, created once —
 * the one the signed-in account is given too, or a tenant filter would hide the rows from it.
 *
 * A row it cannot build — a required field without setter or sample, a required relation whose
 * target requires one more — makes {@see self::canBuild()} false, and the templates leave out the
 * tests that need one rather than write a test that cannot pass.
 */
final readonly class RowBuilder
{
    public function __construct(
        private ModelCatalog $models,
        private SampleValues $samples = new SampleValues(),
    ) {
    }

    public function canBuild(EntityModel $entity, int $depth = 0): bool
    {
        foreach ($this->required($entity, true) as $field) {
            if (null === $entity->setter($field)) {
                return false;
            }

            if ($field->tenant) {
                $tenant = $this->tenantModel($entity);
                if (!$tenant instanceof EntityModel || !$this->canBuild($tenant, 1)) {
                    return false;
                }

                continue;
            }

            if ($field->isRelation()) {
                $target = null === $field->target ? null : $this->models->of($field->target);
                if (!$target instanceof EntityModel || $depth >= 1 || $target->class === $entity->class || !$this->canBuild($target, $depth + 1)) {
                    return false;
                }

                continue;
            }

            if (null === $this->samples->drawn($field, $entity->short)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The model of the tenant the entity belongs to, when it has one.
     */
    public function tenantModel(EntityModel $entity): ?EntityModel
    {
        $tenant = $entity->tenant();

        return !$tenant instanceof FieldModel || null === $tenant->target ? null : $this->models->of($tenant->target);
    }

    /**
     * @return list<EntityModel> the entity, the targets of its required relations, and its tenant
     */
    public function models(EntityModel $entity): array
    {
        $models = [$entity];

        foreach ($this->required($entity, false) as $field) {
            if ($field->isRelation() && null !== $field->target) {
                $target = $this->models->of($field->target);
                if ($target instanceof EntityModel && !\in_array($target, $models, true)) {
                    $models[] = $target;
                }
            }
        }

        $tenant = $this->tenantModel($entity);
        if ($tenant instanceof EntityModel && !\in_array($tenant, $models, true)) {
            $models[] = $tenant;
        }

        return $models;
    }

    /**
     * @return list<string> what the helpers name: entities, enums, the clock, the generator
     */
    public function classes(EntityModel $entity): array
    {
        $classes = [EntityManagerInterface::class, Mt19937::class, Randomizer::class];

        foreach ($this->models($entity) as $model) {
            $classes[] = $model->class;
            foreach ($this->required($model, true) as $field) {
                if (null !== $field->enum) {
                    $classes[] = $field->enum;
                }
                if (\in_array($field->kind, ['date', 'datetime', 'time'], true)) {
                    $classes[] = 'Jul6Art\CoreBundle\Util\Clock';
                }
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * The source of the `create<Entity>()` helpers of the entity, its required relations and its
     * tenant, and of `tenant()` when it has one.
     */
    public function methods(EntityModel $entity): string
    {
        $methods = array_map(fn (EntityModel $model): string => $this->method($model, $entity), $this->models($entity));

        $tenant = $this->tenantModel($entity);
        if ($tenant instanceof EntityModel) {
            array_unshift($methods, implode("\n", [
                '',
                \sprintf('    private ?%s $tenant = null;', $tenant->short),
                '',
                '    /**',
                '     * The tenant of every row of this test, and of the signed-in account.',
                '     */',
                \sprintf('    private function tenant(): %s', $tenant->short),
                '    {',
                \sprintf('        return $this->tenant ??= $this->create%s();', $tenant->short),
                '    }',
            ]));
        }

        return implode("\n", $methods);
    }

    private function method(EntityModel $model, EntityModel $entity): string
    {
        $var = '$'.$model->var;
        $tenant = $this->tenantModel($entity);
        $sets = [];
        foreach ($this->required($model, true) as $field) {
            $setter = (string) $model->setter($field);
            $value = match (true) {
                // The tenant of a row, or of a row it relates to: the test's own.
                $field->tenant, $tenant instanceof EntityModel && $field->target === $tenant->class && $model->class !== $tenant->class => '$this->tenant()',
                $field->isRelation() => \sprintf('$this->create%s($variant)', $field->targetShort()),
                default => (string) $this->samples->drawn($field, $model->short),
            };

            $sets[] = \sprintf('        %s->%s(%s);', $var, $setter, $value);
        }

        // The sample expressions read `$random` and `$i`: declared only when one of them does.
        $code = implode("\n", $sets);
        $lines = ['', \sprintf('    private function create%s(int $variant = 1): %s', $model->short, $model->short), '    {'];
        if (str_contains($code, '$random')) {
            $lines[] = '        $random = new Randomizer(new Mt19937($variant));';
        }
        if (preg_match('/\$i\b/', $code)) {
            $lines[] = '        $i = $variant;';
        }
        $lines[] = \sprintf('        %s = new %s();', $var, $model->short);
        array_push($lines, ...$sets);

        $lines[] = '';
        $lines[] = '        $entityManager = self::getContainer()->get(EntityManagerInterface::class);';
        $lines[] = \sprintf('        $entityManager->persist(%s);', $var);
        $lines[] = '        $entityManager->flush();';
        $lines[] = '';
        $lines[] = \sprintf('        return %s;', $var);
        $lines[] = '    }';

        return implode("\n", $lines);
    }

    /**
     * The fields a row cannot be saved without: the required editable fields, and the tenant.
     *
     * @return list<FieldModel>
     */
    private function required(EntityModel $model, bool $withTenant): array
    {
        $fields = array_values(array_filter(
            $model->editableFields(),
            static fn (FieldModel $field): bool => $field->isRequired() && 'boolean' !== $field->kind && null !== $model->setter($field),
        ));

        $tenant = $model->tenant();
        if ($withTenant && $tenant instanceof FieldModel && $tenant->isRequired() && null !== $model->setter($tenant)) {
            $fields[] = $tenant;
        }

        return $fields;
    }
}
