<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Model;

/**
 * An entity as the templates read it: its names in every case a file needs, and its fields.
 *
 * Built by {@see EntityReader} from the Doctrine mapping, never by hand: the mapping is the truth
 * the generated screens must agree with.
 */
final readonly class EntityModel
{
    /** The short name, `DealStage`. */
    public string $short;

    /** `dealStage`: a variable, a property. */
    public string $var;

    /** `deal_stage`: a translation domain, a table, a permission resource. */
    public string $snake;

    /** `deal-stage`: a URL segment. */
    public string $kebab;

    /** `DEAL_STAGE`: a constant. */
    public string $upper;

    /** `DealStages`. */
    public string $pluralShort;

    /** `dealStages`. */
    public string $plural;

    /** `deal_stages`. */
    public string $pluralSnake;

    /** `deal-stages`. */
    public string $pluralKebab;

    /** The namespace of the entity class. */
    public string $namespace;

    /**
     * @param class-string      $class
     * @param list<FieldModel>  $fields          every mapped field and association, identifier first
     * @param list<string>      $traits          the short names of every trait the class uses,
     *                                           its parents' and its traits' traits included
     * @param class-string|null $repositoryClass the repository the mapping declares
     */
    public function __construct(
        public string $class,
        public string $identifier,
        public array $fields,
        public array $traits = [],
        public ?string $repositoryClass = null,
        public ?string $table = null,
    ) {
        $naming = new Naming();
        $position = strrpos($class, '\\');
        $this->short = false === $position ? $class : substr($class, $position + 1);
        $this->namespace = false === $position ? '' : substr($class, 0, $position);
        $this->var = lcfirst($this->short);
        $this->snake = $naming->asSnakeCase($this->short);
        $this->kebab = $naming->asKebabCase($this->short);
        $this->upper = $naming->asConstant($this->short);
        $this->pluralShort = $naming->pluralize($this->short);
        $this->plural = lcfirst($this->pluralShort);
        $this->pluralSnake = $naming->asSnakeCase($this->pluralShort);
        $this->pluralKebab = $naming->asKebabCase($this->pluralShort);
    }

    public function field(string $name): ?FieldModel
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @return list<FieldModel> what a form writes
     */
    public function editableFields(): array
    {
        return array_values(array_filter($this->fields, static fn (FieldModel $field): bool => $field->isEditable()));
    }

    /**
     * @return list<FieldModel> what a list shows, identifier first
     */
    public function listFields(): array
    {
        return array_values(array_filter($this->fields, static fn (FieldModel $field): bool => $field->isListed()));
    }

    /**
     * @return list<FieldModel> the fields the global search looks into
     */
    public function searchFields(): array
    {
        return array_values(array_filter($this->listFields(), static fn (FieldModel $field): bool => $field->isSearchable()));
    }

    /**
     * @return list<FieldModel> the listed fields a list may order by
     */
    public function sortFields(): array
    {
        return array_values(array_filter($this->listFields(), static fn (FieldModel $field): bool => $field->isSortable()));
    }

    /**
     * @return list<FieldModel> the listed dates, each of which gets a range filter
     */
    public function dateFields(): array
    {
        return array_values(array_filter($this->listFields(), static fn (FieldModel $field): bool => $field->isDate()));
    }

    /**
     * @return list<FieldModel> the listed booleans and enums, each of which gets a choice filter
     */
    public function choiceFields(): array
    {
        return array_values(array_filter($this->listFields(), static fn (FieldModel $field): bool => \in_array($field->kind, ['boolean', 'enum'], true)));
    }

    /**
     * @return list<FieldModel> the many-to-one and one-to-one relations a form writes
     */
    public function relations(): array
    {
        return array_values(array_filter($this->editableFields(), static fn (FieldModel $field): bool => $field->isRelation() && !$field->isCollection));
    }

    /**
     * @return list<FieldModel> the unique columns
     */
    public function uniqueFields(): array
    {
        $identifier = $this->identifier;

        return array_values(array_filter($this->fields, static fn (FieldModel $field): bool => $field->unique && $field->name !== $identifier));
    }

    /**
     * The field that names a row for a person: `name`, `title`, `label`… then the first short text,
     * then the identifier.
     */
    public function display(): string
    {
        foreach (['name', 'title', 'label', 'fullName', 'email', 'code', 'reference'] as $candidate) {
            if ($this->field($candidate) instanceof FieldModel) {
                return $candidate;
            }
        }

        foreach ($this->fields as $field) {
            if ('string' === $field->kind && !$field->generated) {
                return $field->name;
            }
        }

        return $this->identifier;
    }

    /**
     * The relation to the tenant, when the configuration names one and the entity maps it.
     */
    public function tenant(): ?FieldModel
    {
        foreach ($this->fields as $field) {
            if ($field->tenant) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Whether the class uses this trait, by short name (`SoftDeletableTrait`) or full name.
     */
    public function hasTrait(string $trait): bool
    {
        $short = substr($trait, (int) strrpos('\\'.$trait, '\\'));

        return \in_array($short, $this->traits, true);
    }

    /**
     * The setter of a field, when the class has one: `setName`, `addTag` for a collection. Null
     * when the entity offers none — a template leaves such a field out instead of calling a method
     * that does not exist.
     */
    public function setter(FieldModel $field): ?string
    {
        $candidates = $field->isCollection
            ? ['add'.ucfirst(new Naming()->singularize($field->name))]
            : ['set'.ucfirst($field->name), str_starts_with($field->name, 'is') ? 'set'.substr($field->name, 2) : null];

        foreach (array_filter($candidates) as $method) {
            if (method_exists($this->class, $method)) {
                return $method;
            }
        }

        return null;
    }

    /**
     * The getter of a field, when the class has one: `getName`, `isActive`, `hasChildren`.
     */
    public function getter(FieldModel $field): ?string
    {
        $name = ucfirst($field->name);

        foreach (['get'.$name, 'is'.$name, 'has'.$name, $field->name] as $method) {
            if (method_exists($this->class, $method)) {
                return $method;
            }
        }

        return null;
    }

    public function isSoftDeletable(): bool
    {
        return $this->hasTrait('SoftDeletableTrait');
    }

    public function isTimestampable(): bool
    {
        return $this->hasTrait('TimestampableTrait') || $this->hasTrait('CreatedAtTrait');
    }
}
