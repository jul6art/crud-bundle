<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Support;

use Jul6Art\CrudBundle\Tests\Fixtures\Account\Member;

/**
 * What a project's accounts need to reach a screen, as devingame and devinthedocs keep it: here, a role.
 */
final class Accounts
{
    public static function ready(Member $member): Member
    {
        return $member->setRoles([...$member->getRoles(), 'ROLE_READY']);
    }
}
