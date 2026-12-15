<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Fixtures\Account;

use Jul6Art\CrudBundle\Tests\Fixtures\Entity\Company;

/**
 * An account that is not the skeleton's User: no first or last name, and it belongs to a company.
 */
final class Member
{
    private string $email = '';

    /** @var list<string> */
    private array $roles = [];

    private ?Company $company = null;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(?Company $company): static
    {
        $this->company = $company;

        return $this;
    }
}
