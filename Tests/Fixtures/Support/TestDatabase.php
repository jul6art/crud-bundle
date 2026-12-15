<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Support;

use Doctrine\ORM\EntityManagerInterface;

/**
 * A project's own reset of its test database, as cegeta, cereezer, devingame and devinthedocs keep one.
 */
final class TestDatabase
{
    public static function reset(EntityManagerInterface $entityManager): void
    {
        $entityManager->clear();
    }
}
