<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, $classes->fqcn('voter'), 'PHPUnit\Framework\TestCase', 'Symfony\Bundle\SecurityBundle\Security', 'Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken', 'Symfony\Component\Security\Core\Authorization\Voter\VoterInterface', 'Symfony\Component\Security\Core\User\InMemoryUser') ?>

/**
 * <?= $classes->short('voter') ?>, decided both ways.
 */
final class <?= $class_name ?> extends TestCase
{
    public function testAnyAccountListsButOnlyAnAdministratorCreates(): void
    {
        self::assertTrue($this->granted(false, <?= $classes->short('voter') ?>::LIST));
        self::assertFalse($this->granted(false, <?= $classes->short('voter') ?>::CREATE));
        self::assertTrue($this->granted(true, <?= $classes->short('voter') ?>::CREATE));
    }
<?php if (null === $entity->tenant()): ?>

    public function testOnlyAnAdministratorEditsOrDeletes(): void
    {
        $<?= $entity->var ?> = new <?= $entity->short ?>();

        self::assertTrue($this->granted(false, <?= $classes->short('voter') ?>::VIEW, $<?= $entity->var ?>));
        self::assertFalse($this->granted(false, <?= $classes->short('voter') ?>::EDIT, $<?= $entity->var ?>));
        self::assertFalse($this->granted(false, <?= $classes->short('voter') ?>::DELETE, $<?= $entity->var ?>));
        self::assertTrue($this->granted(true, <?= $classes->short('voter') ?>::EDIT, $<?= $entity->var ?>));
        self::assertTrue($this->granted(true, <?= $classes->short('voter') ?>::DELETE, $<?= $entity->var ?>));
    }
<?php endif; ?>

    public function testAnAttributeItDoesNotCarryLeavesItAbstaining(): void
    {
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter(true)->vote($this->token(true), null, ['ROLE_ADMIN']));
    }

    private function granted(bool $isAdmin, string $attribute, mixed $subject = null): bool
    {
        return VoterInterface::ACCESS_GRANTED === $this->voter($isAdmin)->vote($this->token($isAdmin), $subject, [$attribute]);
    }

    private function voter(bool $isAdmin): <?= $classes->short('voter') ?><?= "\n" ?>
    {
        // The stored role stands for the hierarchy: what `Security::isGranted()` would answer.
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn($isAdmin);

        $voter = new <?= $classes->short('voter') ?>();
        $voter->setSecurity($security);

        return $voter;
    }

    private function token(bool $isAdmin): UsernamePasswordToken
    {
        $roles = $isAdmin ? ['ROLE_ADMIN'] : ['ROLE_USER'];

        return new UsernamePasswordToken(new InMemoryUser($isAdmin ? 'admin' : 'member', null, $roles), 'main', $roles);
    }
}
