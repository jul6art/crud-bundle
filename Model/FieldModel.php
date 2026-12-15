<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Model;

/**
 * One mapped field or association of an entity, as a template reads it.
 *
 * Everything a template branches on is decided here, once, from the Doctrine mapping: the `kind`
 * (what the field *is* for a screen — an e-mail, an amount, a date, a relation), whether a form may
 * write it, whether a list may sort or search it. A template that re-derived these from the raw
 * Doctrine type would drift from its neighbours; reading them here keeps the datatable, the form, the
 * fixtures and the tests of one entity in agreement.
 */
final readonly class FieldModel
{
    public const array KINDS = [
        'string', 'email', 'url', 'phone', 'text', 'integer', 'money', 'decimal', 'float', 'boolean',
        'date', 'datetime', 'time', 'enum', 'json', 'uuid', 'relation', 'collection', 'other',
    ];

    /**
     * @param string            $name      the property name
     * @param string            $kind      one of {@see KINDS}
     * @param string            $type      the Doctrine type, or the association type (`many_to_one`…)
     * @param string            $phpType   what a typed signature writes: `string`, `int`, `bool`,
     *                                     `float`, `array`, or a class name with a leading backslash
     * @param class-string|null $enum      the enum a column is mapped to
     * @param class-string|null $target    the entity an association points to
     * @param bool              $generated written by the application itself (identifier,
     *                                     timestamps, soft deletion, authorship), never by a form
     * @param bool              $tenant    the relation to the tenant a row belongs to
     */
    public function __construct(
        public string $name,
        public string $kind,
        public string $type,
        public string $phpType,
        public bool $nullable,
        public ?int $length = null,
        public bool $unique = false,
        public ?string $enum = null,
        public ?string $target = null,
        public bool $isCollection = false,
        public bool $owning = true,
        public bool $generated = false,
        public bool $tenant = false,
        public ?int $precision = null,
        public ?int $scale = null,
    ) {
    }

    public function isRelation(): bool
    {
        return null !== $this->target;
    }

    public function isDate(): bool
    {
        return \in_array($this->kind, ['date', 'datetime'], true);
    }

    public function isText(): bool
    {
        return \in_array($this->kind, ['string', 'email', 'url', 'phone', 'text'], true);
    }

    /**
     * A field a form writes: not generated, not the tenant (set from the account, never from the
     * request), not the inverse side of an association, not a JSON blob nor a generated identifier.
     */
    public function isEditable(): bool
    {
        return !$this->generated
            && !$this->tenant
            && $this->owning
            && !\in_array($this->kind, ['json', 'uuid', 'other'], true);
    }

    /**
     * A required field: the column refuses NULL. A collection is never required.
     */
    public function isRequired(): bool
    {
        return !$this->nullable && !$this->isCollection;
    }

    /**
     * A list may order by it: a scalar the database compares cheaply. JSON and long text are
     * not, nor is a collection — and a relation is ordered by nothing a reader recognises.
     */
    public function isSortable(): bool
    {
        return !\in_array($this->kind, ['text', 'json', 'relation', 'collection', 'other'], true);
    }

    /**
     * The global search box may look into it: short text only.
     */
    public function isSearchable(): bool
    {
        return \in_array($this->kind, ['string', 'email', 'url', 'phone'], true);
    }

    /**
     * Shown in a list. Long text, JSON and collections are for the record's page.
     */
    public function isListed(): bool
    {
        // The soft-deletion date tints a row, it is not a column; the last change and the authors
        // belong to the record's page.
        return !\in_array($this->kind, ['text', 'json', 'collection', 'other'], true)
            && !$this->tenant
            && !\in_array($this->name, ['deletedAt', 'updatedAt', 'createdBy', 'updatedBy'], true);
    }

    /**
     * Whether the target entity is an API Platform resource: a list can then show the relation by
     * its IRI. Without it, serializing the relation would fail on the first row.
     */
    public function isTargetResource(): bool
    {
        if (null === $this->target || !class_exists($this->target)) {
            return false;
        }

        return [] !== new \ReflectionClass($this->target)->getAttributes('ApiPlatform\\Metadata\\ApiResource');
    }

    /**
     * The property that names a row of the target for a person: what a choice list shows.
     */
    public function targetDisplay(): string
    {
        if (null === $this->target || !class_exists($this->target)) {
            return 'id';
        }

        $class = new \ReflectionClass($this->target);
        foreach (['name', 'title', 'label', 'fullName', 'email', 'code', 'reference'] as $candidate) {
            if ($class->hasProperty($candidate) || $class->hasMethod('get'.ucfirst($candidate))) {
                return $candidate;
            }
        }

        return 'id';
    }

    /**
     * The short name of the target entity or of the enum.
     */
    public function targetShort(): ?string
    {
        $class = $this->target ?? $this->enum;

        return null === $class ? null : substr($class, (int) strrpos('\\'.$class, '\\'));
    }
}
