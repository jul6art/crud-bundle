<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Enum;

enum ContactStatus: string
{
    case Lead = 'lead';
    case Customer = 'customer';
}
