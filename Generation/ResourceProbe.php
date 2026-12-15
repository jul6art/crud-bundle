<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

/**
 * Whether API Platform already exposes a class — by an attribute, a YAML or XML resource, a
 * resource of its own: then a second `#[ApiResource]` would publish the same paths twice.
 *
 * Asked of API Platform's own metadata, the only source that knows every way a class is exposed.
 * Without API Platform, nothing is a resource.
 */
final readonly class ResourceProbe
{
    /**
     * @param object|null $factory API Platform's `ResourceMetadataCollectionFactoryInterface`
     */
    public function __construct(private ?object $factory = null)
    {
    }

    public function isResource(string $class): bool
    {
        if (null === $this->factory || !method_exists($this->factory, 'create')) {
            return false;
        }

        try {
            $collection = \call_user_func([$this->factory, 'create'], $class);
        } catch (\Throwable) {
            return false; // a class API Platform cannot read is no resource of its
        }

        return is_countable($collection) && \count($collection) > 0;
    }
}
