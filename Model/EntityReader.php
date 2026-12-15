<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Model;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use Doctrine\ORM\Mapping\ManyToManyOwningSideMapping;
use Doctrine\ORM\Mapping\MappedSuperclass;
use Doctrine\ORM\Mapping\ToOneOwningSideMapping;
use Doctrine\Persistence\ManagerRegistry;
use Jul6Art\CrudBundle\Exception\CrudException;

/**
 * Reads an entity's Doctrine mapping into the model the templates receive.
 *
 * The entity is resolved from what a person types: a full class name, or a short name looked for
 * among every mapped class — the root namespace first, so `Contact` is `App\Entity\Contact` before
 * it is `App\Modules\Crm\Entity\Contact`. Two candidates outside it are refused, naming both.
 */
final readonly class EntityReader
{
    /**
     * Properties the core-bundle traits write — never a form.
     */
    private const array GENERATED = ['createdAt', 'updatedAt', 'deletedAt', 'createdBy', 'updatedBy'];

    public function __construct(
        private ManagerRegistry $registry,
        private Naming $naming = new Naming(),
    ) {
    }

    /**
     * @return list<class-string> every mapped, non-abstract entity, sorted
     */
    public function entityClasses(): array
    {
        $classes = [];

        foreach ($this->registry->getManagers() as $manager) {
            foreach ($manager->getMetadataFactory()->getAllMetadata() as $metadata) {
                if ($metadata instanceof ClassMetadata && !$metadata->isMappedSuperclass && !$metadata->isEmbeddedClass && !$metadata->getReflectionClass()->isAbstract()) {
                    $classes[] = $metadata->getName();
                }
            }
        }

        sort($classes);

        return array_values(array_unique($classes));
    }

    /**
     * @return class-string
     */
    public function resolve(string $name, string $rootNamespace): string
    {
        $name = ltrim($name, '\\');
        $classes = $this->entityClasses();

        if (\in_array($name, $classes, true)) {
            return $name;
        }

        $short = $this->naming->asClassName($name);
        $matches = array_values(array_filter($classes, static fn (string $class): bool => str_ends_with('\\'.$class, '\\'.$short)));

        if (1 === \count($matches)) {
            return $matches[0];
        }

        $preferred = $rootNamespace.'\\Entity\\'.$short;
        if (\in_array($preferred, $matches, true)) {
            return $preferred;
        }

        if ([] === $matches) {
            $this->refuseWhatIsNoEntity($name);

            throw new CrudException(\sprintf('No mapped entity is named "%s". If its class has just been written, run "composer dump-autoload": an authoritative class map only loads the classes it lists.', $name));
        }

        throw new CrudException(\sprintf('"%s" names several entities (%s): give the full class name.', $name, implode(', ', $matches)));
    }

    /**
     * A class that exists and is no entity says so, rather than looking like a typo: a mapped
     * superclass (its fields are mapped on the entities extending it), an abstract class.
     */
    private function refuseWhatIsNoEntity(string $name): void
    {
        if (!class_exists($name)) {
            return;
        }

        $class = new \ReflectionClass($name);

        if ([] !== $class->getAttributes(MappedSuperclass::class)) {
            throw new CrudException(\sprintf('"%s" is a mapped superclass: its fields are mapped on the entities extending it, and a CRUD is generated for one of them.', $name));
        }

        if ($class->isAbstract()) {
            throw new CrudException(\sprintf('"%s" is abstract: a CRUD is generated for a concrete entity.', $name));
        }
    }

    /**
     * @param class-string $class
     */
    public function read(string $class, ?string $tenant = null): EntityModel
    {
        $manager = $this->registry->getManagerForClass($class);
        $metadata = $manager?->getClassMetadata($class);

        if (!$metadata instanceof ClassMetadata) {
            throw new CrudException(\sprintf('"%s" is not mapped by the Doctrine ORM.', $class));
        }

        $identifier = $metadata->getIdentifierFieldNames()[0] ?? 'id';
        $fields = [];

        foreach ($metadata->fieldMappings as $name => $mapping) {
            if (str_contains($name, '.')) {
                continue; // a field of an embeddable: the embeddable is edited as a whole, by hand
            }

            $fields[] = $this->field($name, $mapping, $name === $identifier || \in_array($name, self::GENERATED, true));
        }

        foreach ($metadata->associationMappings as $name => $mapping) {
            $fields[] = $this->association($name, $mapping, $name === $tenant || \in_array($name, self::GENERATED, true));
        }

        // Identifier first, then the declaration order of the class: the order a person reads.
        $order = array_flip(array_map(static fn (\ReflectionProperty $property): string => $property->getName(), $metadata->getReflectionClass()->getProperties()));
        usort($fields, static function (FieldModel $a, FieldModel $b) use ($identifier, $order): int {
            if ($a->name === $identifier || $b->name === $identifier) {
                return $a->name === $identifier ? -1 : 1;
            }

            return ($order[$a->name] ?? \PHP_INT_MAX) <=> ($order[$b->name] ?? \PHP_INT_MAX);
        });

        $fields = array_map(static fn (FieldModel $field): FieldModel => $field->name === $tenant ? new FieldModel(
            $field->name,
            $field->kind,
            $field->type,
            $field->phpType,
            $field->nullable,
            $field->length,
            $field->unique,
            $field->enum,
            $field->target,
            $field->isCollection,
            $field->owning,
            $field->generated,
            true,
        ) : $field, $fields);

        /** @var class-string|null $repository */
        $repository = $metadata->customRepositoryClassName;

        return new EntityModel($class, $identifier, $fields, $this->traits($class), $repository, $metadata->getTableName());
    }

    private function field(string $name, FieldMapping $mapping, bool $generated): FieldModel
    {
        $type = $mapping->type;
        $enum = $mapping->enumType;

        if (null !== $enum) {
            return new FieldModel($name, 'enum', $type, '\\'.$enum, (bool) $mapping->nullable, unique: (bool) $mapping->unique, enum: $enum, generated: $generated);
        }

        [$kind, $phpType] = match ($type) {
            'string', 'ascii_string', 'encrypted_string' => [$this->textKind($name, $type), 'string'],
            'text' => ['text', 'string'],
            'integer', 'smallint', 'bigint' => [$this->isMoney($name) ? 'money' : 'integer', 'int'],
            'decimal' => ['decimal', 'string'],
            'float', 'smallfloat' => ['float', 'float'],
            'boolean' => ['boolean', 'bool'],
            'date', 'date_immutable' => ['date', '\\DateTimeImmutable'],
            'datetime', 'datetime_immutable', 'datetimetz', 'datetimetz_immutable' => ['datetime', '\\DateTimeImmutable'],
            'time', 'time_immutable' => ['time', '\\DateTimeImmutable'],
            'json', 'simple_array' => ['json', 'array'],
            'uuid', 'ulid', 'guid' => ['uuid', 'string'],
            default => ['other', 'mixed'],
        };

        return new FieldModel(
            $name,
            $kind,
            $type,
            $phpType,
            (bool) $mapping->nullable,
            $mapping->length,
            (bool) $mapping->unique,
            generated: $generated,
            precision: $mapping->precision,
            scale: $mapping->scale,
        );
    }

    private function association(string $name, AssociationMapping $mapping, bool $generated): FieldModel
    {
        /** @var class-string $target */
        $target = $mapping->targetEntity;
        $short = '\\'.$target;

        if ($mapping->isToOne()) {
            $nullable = true;
            $unique = false;

            if ($mapping instanceof ToOneOwningSideMapping) {
                foreach ($mapping->joinColumns as $joinColumn) {
                    $nullable = $joinColumn->nullable ?? true;
                    $unique = (bool) $joinColumn->unique;

                    break;
                }
            }

            return new FieldModel($name, 'relation', $mapping->isManyToOne() ? 'many_to_one' : 'one_to_one', $short, $nullable, unique: $unique, target: $target, owning: $mapping->isOwningSide(), generated: $generated);
        }

        return new FieldModel(
            $name,
            'collection',
            $mapping->isManyToMany() ? 'many_to_many' : 'one_to_many',
            Collection::class,
            true,
            target: $target,
            isCollection: true,
            owning: $mapping instanceof ManyToManyOwningSideMapping,
            generated: $generated,
        );
    }

    /**
     * A short text says what it holds by its name more than by its type.
     */
    private function textKind(string $name, string $type): string
    {
        if ('encrypted_string' === $type) {
            return 'other'; // never searched, never listed: a value encrypted at rest stays out of sight
        }

        $lower = strtolower($name);

        return match (true) {
            str_contains($lower, 'email') => 'email',
            str_contains($lower, 'url'), str_contains($lower, 'website') => 'url',
            str_contains($lower, 'phone'), str_contains($lower, 'mobile') => 'phone',
            default => 'string',
        };
    }

    /**
     * An amount is an integer in cents by the house rule: `amountCents`, `priceCents`, `totalCents`.
     */
    private function isMoney(string $name): bool
    {
        return str_ends_with($name, 'Cents');
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private function traits(string $class): array
    {
        $traits = [];

        for ($current = new \ReflectionClass($class); false !== $current; $current = $current->getParentClass()) {
            $pending = $current->getTraits();

            while ([] !== $pending) {
                $trait = array_shift($pending);
                $traits[] = $trait->getShortName();
                array_push($pending, ...array_values($trait->getTraits()));
            }
        }

        return array_values(array_unique($traits));
    }
}
