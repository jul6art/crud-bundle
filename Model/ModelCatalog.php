<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Model;

/**
 * Other entities' models — `$models` in a template: a test that needs a row of a related entity
 * builds it from that entity's own mapping.
 */
final class ModelCatalog
{
    /** @var array<string, EntityModel> */
    private array $models = [];

    /**
     * @param string|null $tenant the relation to the tenant: read on the related entities too, so that
     *                            their own tenant is the test's, not a row to build
     */
    public function __construct(
        private readonly ?EntityReader $reader = null,
        private readonly ?string $tenant = null,
    ) {
    }

    /**
     * @param class-string $class
     */
    public function of(string $class): ?EntityModel
    {
        if (!$this->reader instanceof EntityReader) {
            return null;
        }

        return $this->models[$class] ??= $this->reader->read($class, $this->tenant);
    }
}
