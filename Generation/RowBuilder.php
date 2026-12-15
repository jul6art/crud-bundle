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
 * level deep. A row it cannot build — a required field without setter or sample, a required
 * relation whose target requires one more — makes {@see self::canBuild()} false, and the templates
 * leave out the tests that need one rather than write a test that cannot pass.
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
        foreach ($entity->editableFields() as $field) {
            if (!$field->isRequired() || 'boolean' === $field->kind) {
                continue;
            }

            if (null === $entity->setter($field)) {
                return false;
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
     * @return list<EntityModel> the entity, then the targets of its required relations
     */
    public function models(EntityModel $entity): array
    {
        $models = [$entity];

        foreach ($entity->editableFields() as $field) {
            if ($field->isRelation() && $field->isRequired() && null !== $field->target) {
                $target = $this->models->of($field->target);
                if ($target instanceof EntityModel && !\in_array($target, $models, true)) {
                    $models[] = $target;
                }
            }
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
            foreach ($this->required($model) as $field) {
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
     * The source of the `create<Entity>()` helpers of the entity and its required relations.
     */
    public function methods(EntityModel $entity): string
    {
        return implode("\n", array_map($this->method(...), $this->models($entity)));
    }

    private function method(EntityModel $model): string
    {
        $var = '$'.$model->var;
        $sets = [];
        foreach ($this->required($model) as $field) {
            $setter = (string) $model->setter($field);
            $value = $field->isRelation()
                ? \sprintf('$this->create%s($variant)', $field->targetShort())
                : (string) $this->samples->drawn($field, $model->short);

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
     * @return list<FieldModel> the fields a row cannot be saved without
     */
    private function required(EntityModel $model): array
    {
        return array_values(array_filter(
            $model->editableFields(),
            static fn (FieldModel $field): bool => $field->isRequired() && 'boolean' !== $field->kind && null !== $model->setter($field),
        ));
    }
}
