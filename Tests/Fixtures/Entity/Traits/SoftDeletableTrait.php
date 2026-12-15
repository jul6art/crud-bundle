<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

/**
 * Stands for core-bundle's trait of the same short name, which is how the bundle recognises it.
 */
trait SoftDeletableTrait
{
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function softDelete(): void
    {
        $this->deletedAt = new \DateTimeImmutable('2026-01-01');
    }

    public function isDeleted(): bool
    {
        return null !== $this->deletedAt;
    }
}
