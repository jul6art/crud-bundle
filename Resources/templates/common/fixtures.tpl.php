<?php
// The tenant is no field of a form, and yet a row cannot be saved without it: the fixtures set it,
// from the rows its own fixtures loaded, as they set a required relation.
$tenant = $entity->tenant();
$linked = $entity->relations();
$fields = $entity->editableFields();
if (null !== $tenant && null !== $entity->setter($tenant)) {
    $linked[] = $tenant;
    $fields[] = $tenant;
}
$targets = [];
foreach ($linked as $relation) {
    foreach ([$namespace.'\\'.$relation->targetShort().'Fixtures', $root.'\\DataFixtures\\'.$relation->targetShort().'Fixtures'] as $fixture) {
        if (class_exists($fixture) && $relation->target !== $entity->class) {
            $targets[$relation->name] = $fixture;
            break;
        }
    }
}
$enums = [];
$needsClock = false;
foreach ($entity->editableFields() as $field) {
    if (null !== $field->enum) {
        $enums[] = $field->enum;
    }
    $needsClock = $needsClock || \in_array($field->kind, ['date', 'datetime', 'time'], true);
}
$requiredRelations = array_filter($linked, static fn ($relation): bool => $relation->isRequired());
$drawn = implode(' ', array_filter(array_map(static fn ($field): ?string => null === $entity->setter($field) ? null : $samples->drawn($field, $entity->short), $entity->editableFields())));
$usesRandom = str_contains($drawn, '$random');
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Doctrine\Bundle\FixturesBundle\Fixture', 'Doctrine\Persistence\ObjectManager', [] !== $targets ? 'Doctrine\Common\DataFixtures\DependentFixtureInterface' : null, $needsClock ? 'Jul6Art\CoreBundle\Util\Clock' : null, $usesRandom ? 'Random\Engine\Mt19937' : null, $usesRandom ? 'Random\Randomizer' : null, ...array_map(static fn ($relation): string => (string) $relation->target, $linked), ...array_values($targets), ...$enums) ?>

/**
 * Invented <?= $entity->plural ?>, the same every load: the generator is seeded.
 *
 * ⚠️ `new Randomizer(new Mt19937($seed))`, never `mt_srand()` + `mt_rand()`: php-cs-fixer's
 * migration rules turn those into `srand()` + `random_int()`, which no seed reaches.
 */
final class <?= $class_name ?> extends Fixture<?= [] !== $targets ? ' implements DependentFixtureInterface' : '' ?><?= "\n" ?>
{
<?php if ($usesRandom): ?>
    private const int SEED = <?= abs(crc32($entity->class)) % 100000 ?>;
<?php endif; ?>
    private const int COUNT = 20;

    #[\Override]
    public function load(ObjectManager $manager): void
    {
<?php if ($usesRandom): ?>
        $random = new Randomizer(new Mt19937(self::SEED));
<?php endif; ?>
<?php foreach ($linked as $relation): ?>
        $<?= $relation->name ?>Choices = $manager->getRepository(<?= $relation->targetShort() ?>::class)->findAll();
<?php endforeach; ?>
<?php if ([] !== $requiredRelations): ?>

        if (<?= implode(' || ', array_map(static fn ($relation): string => '[] === $'.$relation->name.'Choices', $requiredRelations)) ?>) {
            return; // nothing to attach a row to: load the fixtures of the related entities first
        }
<?php endif; ?>

        for ($i = 1; $i <= self::COUNT; ++$i) {
            $<?= $entity->var ?> = new <?= $entity->short ?>();
<?php foreach ($fields as $field):
    $setter = $entity->setter($field);
    if (null === $setter) {
        continue;
    }
    if ($field->isRelation() && !$field->isCollection):
?>
<?php if ($field->isRequired()): ?>
            $<?= $entity->var ?>-><?= $setter ?>($<?= $field->name ?>Choices[($i - 1) % \count($<?= $field->name ?>Choices)]);
<?php else: ?>
            $<?= $entity->var ?>-><?= $setter ?>($<?= $field->name ?>Choices[($i - 1) % max(1, \count($<?= $field->name ?>Choices))] ?? null);
<?php endif; ?>
<?php
    elseif (null !== $value = $samples->drawn($field, $entity->short)):
?>
            $<?= $entity->var ?>-><?= $setter ?>(<?= $value ?>);
<?php endif; endforeach; ?>

            $manager->persist($<?= $entity->var ?>);
        }

        $manager->flush();
    }
<?php if ([] !== $targets): ?>

    #[\Override]
    public function getDependencies(): array
    {
        return [<?= implode(', ', array_map(static fn (string $class): string => substr($class, (int) strrpos('\\'.$class, '\\')).'::class', array_values(array_unique($targets)))) ?>];
    }
<?php endif; ?>
}
