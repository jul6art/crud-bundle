<?php echo "<?php\n"; ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Jul6Art\CoreBundle\Security\Voter\AbstractVoter', 'Symfony\Component\Security\Core\User\UserInterface') ?>

/**
 * Who may do what with <?= $entity->short ?>: one attribute per exposed action.
 *
 * A route, an operation or a menu entry names one of these constants, never a role: the rule lives
 * here, where its test proves it.
 *
 * @extends AbstractVoter<string, <?= $entity->short ?>|null>
 */
final class <?= $class_name ?> extends AbstractVoter
{
    public const string LIST = '<?= $entity->upper ?>_LIST';
    public const string VIEW = '<?= $entity->upper ?>_VIEW';
    public const string CREATE = '<?= $entity->upper ?>_CREATE';
    public const string EDIT = '<?= $entity->upper ?>_EDIT';
    public const string DELETE = '<?= $entity->upper ?>_DELETE';

    #[\Override]
    protected function attributes(): array
    {
        return [self::LIST, self::VIEW, self::CREATE, self::EDIT, self::DELETE];
    }

    #[\Override]
    protected function subjects(): array
    {
        return [<?= $entity->short ?>::class];
    }

    #[\Override]
    protected function decide(string $attribute, mixed $subject, UserInterface $user): bool
    {
        $isAdmin = $this->hasRole('ROLE_ADMIN');

        return match ($attribute) {
            // Reading: any account. Writing: an administrator.
            self::LIST => true,
            self::CREATE => $isAdmin,
            // Without a row (EasyAdmin's creation page asks), reading is what LIST says.
            self::VIEW => <?= null !== $entity->tenant() ? '!$subject instanceof '.$entity->short.' || $this->sameTenant($subject, $user)' : 'true' ?>,
            self::EDIT, self::DELETE => $isAdmin && $subject instanceof <?= $entity->short ?><?= null !== $entity->tenant() ? ' && $this->sameTenant($subject, $user)' : '' ?>,
            default => false,
        };
    }
<?php if ('' !== ($options['voter_class_subject'] ?? '')): ?>

    /**
     * EasyAdmin passes the entity's class, not a row, for the actions without one (INDEX, NEW):
     * the voter answers for both.
     */
    #[\Override]
    public function supportsType(string $subjectType): bool
    {
        return 'string' === $subjectType || parent::supportsType($subjectType);
    }

    #[\Override]
    protected function supportsSubject(mixed $subject): bool
    {
        return <?= $entity->short ?>::class === $subject || parent::supportsSubject($subject);
    }
<?php endif; ?>
<?php if (null !== $tenant = $entity->tenant()): ?>

    /**
     * A row of another tenant is never anybody's here.
     */
    private function sameTenant(<?= $entity->short ?> $subject, UserInterface $user): bool
    {
        return method_exists($user, 'get<?= ucfirst($tenant->name) ?>') && $subject->get<?= ucfirst($tenant->name) ?>() === $user->get<?= ucfirst($tenant->name) ?>();
    }
<?php endif; ?>
}
