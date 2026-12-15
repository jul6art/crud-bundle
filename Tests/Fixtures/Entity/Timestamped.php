<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A mapped superclass: mapped, and yet no entity a CRUD can be generated for.
 */
#[ORM\MappedSuperclass]
abstract class Timestamped
{
    #[ORM\Column(nullable: true)]
    protected ?\DateTimeImmutable $stampedAt = null;
}
