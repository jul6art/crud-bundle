<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Model\EntityModel;
use Jul6Art\CrudBundle\Model\FieldModel;

/**
 * The account the generated tests sign in with — `$account` in a template.
 *
 * Its class is the option `user_class`: auth-bundle's User by default, built through its
 * UserFactory as the skeleton does; any other class is built with the setters it has, so that a
 * project's own account (devinthecode's App\Modules\Account\Entity\User) needs no template of its own.
 */
final readonly class Account
{
    public const string AUTH_USER = 'Jul6Art\AuthBundle\Entity\User';

    public const string AUTH_FACTORY = 'Jul6Art\AuthBundle\Factory\UserFactory';

    /** The short name of the class. */
    public string $short;

    /**
     * @param string $class the account's class, as the option `user_class` names it
     */
    public function __construct(public string $class)
    {
        $this->short = substr($class, (int) strrpos('\\'.$class, '\\'));
    }

    /**
     * The factory the account is built through: auth-bundle's, for auth-bundle's User only.
     */
    public function factory(): ?string
    {
        return self::AUTH_USER === $this->class ? self::AUTH_FACTORY : null;
    }

    /**
     * A role, as the class names it when it has the constant (`User::ROLE_ADMIN`), as a string otherwise.
     */
    public function role(string $name): string
    {
        $constant = 'ROLE_'.strtoupper($name);

        return self::AUTH_USER === $this->class || \defined($this->class.'::'.$constant) ? $this->short.'::'.$constant : "'".$constant."'";
    }

    /**
     * The setter the account is put in the tenant of the test's rows with — when the entity has a
     * tenant, the test can build its rows, and the account class has the setter.
     */
    public function tenantSetter(EntityModel $entity, bool $canBuild): ?string
    {
        $tenant = $entity->tenant();
        if (!$tenant instanceof FieldModel || !$canBuild) {
            return null;
        }

        $setter = 'set'.ucfirst($tenant->name);

        return method_exists($this->class, $setter) ? $setter : null;
    }

    /**
     * The statements that build the account in `$var`: the factory, or `new` and the setters the
     * class has. The password is the template's: it needs the hasher of the test.
     *
     * @param string      $email  an expression: `$email`, `uniqid('crud', false).'@example.test'`
     * @param string      $roles  an expression: `[$role]`
     * @param string|null $tenant the setter of the tenant ({@see self::tenantSetter()}), given `$this->tenant()`
     */
    public function create(string $var, string $email, string $roles, ?string $tenant = null, string $indent = '        '): string
    {
        if (null !== $this->factory()) {
            $lines = [\sprintf('%s = UserFactory::create()->setEmail(%s)->setRoles(%s);', $var, $email, $roles)];
        } else {
            $lines = [\sprintf('%s = new %s();', $var, $this->short)];
            $setters = [
                'setEmail' => $email,
                'setFirstName' => "'Ada'",
                'setLastName' => "'Lovelace'",
                'setRoles' => $roles,
                'setIsActive' => 'true',
            ];
            foreach ($setters as $method => $value) {
                if (method_exists($this->class, $method)) {
                    $lines[] = \sprintf('%s->%s(%s);', $var, $method, $value);
                }
            }
        }

        if (null !== $tenant) {
            $lines[] = "// The account belongs to the tenant of the test's rows: a tenant filter would hide them otherwise.";
            $lines[] = \sprintf('%s->%s($this->tenant());', $var, $tenant);
        }

        return implode("\n", array_map(static fn (string $line): string => $indent.$line, $lines));
    }
}
