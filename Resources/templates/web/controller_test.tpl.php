<?php
$testDatabase = $paths->className((string) ($options['test_database'] ?? '{root}\\Tests\\Support\\TestDatabase'));
// The project's own reset of the test database, when it has one: it knows its database better than SchemaTool.
$testDatabase = class_exists($testDatabase) && method_exists($testDatabase, 'reset') ? $testDatabase : null;
$path = $route['path'];
$form = $entity->snake;
$canBuild = $rows->canBuild($entity);
$constrained = static function ($field) use ($entity): bool {
    if (!property_exists($entity->class, $field->name)) {
        return false;
    }
    foreach (new \ReflectionProperty($entity->class, $field->name)->getAttributes() as $attribute) {
        if (\in_array(substr($attribute->getName(), (int) strrpos($attribute->getName(), '\\') + 1), ['NotBlank', 'NotNull'], true)) {
            return true;
        }
    }

    return false;
};
$guarded = array_values(array_filter($entity->editableFields(), static fn ($field): bool => $field->isRequired() && \in_array($field->kind, ['string', 'email', 'url', 'phone', 'text'], true) && $constrained($field)));
$guardedNames = array_map(static fn ($field): string => $field->name, $guarded);
$submittable = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field) && !$field->isCollection));
$scalar = array_values(array_filter($submittable, static fn ($field): bool => \in_array($field->kind, ['string', 'email', 'url', 'phone', 'text'], true)));
$edited = $scalar[0] ?? null;

$values = implode(' ', array_filter(array_map(static fn ($field): ?string => $samples->submitted($field, $entity->short, 2), $submittable)));
$payload = static function (bool $blank) use ($submittable, $samples, $entity, $guardedNames): void {
    foreach ($submittable as $field) {
        if ($field->isRelation()) {
            if ($field->isRequired()) {
                echo "            '".$field->name."' => (string) $".$field->name.'->get'.ucfirst($entity->identifier)."(),\n";
            }
            continue;
        }
        $value = $blank && \in_array($field->name, $guardedNames, true) ? "''" : $samples->submitted($field, $entity->short, 2);
        if (null === $value || 'boolean' === $field->kind) {
            continue;
        }
        echo "            '".$field->name."' => ".$value.",\n";
    }
};
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    'Doctrine\ORM\EntityManagerInterface',
    null === $testDatabase ? 'Doctrine\ORM\Tools\SchemaTool' : $testDatabase,
    $account->class,
    $account->factory(),
    $account->ready,
    'PHPUnit\Framework\Attributes\CoversNothing',
    'Symfony\Bundle\FrameworkBundle\KernelBrowser',
    'Symfony\Bundle\FrameworkBundle\Test\WebTestCase',
    'Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface',
    str_contains($values, 'Clock::') ? 'Jul6Art\CoreBundle\Util\Clock' : null,
    ...($canBuild ? $rows->classes($entity) : []),
    ...array_map(static fn ($field): string => (string) ($field->enum ?? $field->target), array_filter($submittable, static fn ($field): bool => null !== $field->enum || ($field->isRelation() && $field->isRequired()))),
) ?>

/**
 * The screens of <?= $entity->short ?>, each route both ways: without an account, refused to a
 * plain account when it asks more, granted to its role — the decisions of <?= $classes->short('voter') ?>.
 */
#[CoversNothing]
final class <?= $class_name ?> extends WebTestCase
{
    public function testTheListIsClosedWithoutAnAccount(): void
    {
        $client = self::createClient();
        $client->request('GET', '<?= $path ?>');

        self::assertResponseRedirects();
    }

    /**
     * The list is the voter's to decide; `access_control` may close its prefix to an administrator
     * first — `^/admin` does in this mode. Both answer before a row is read.
     */
    public function testAnAdministratorReadsTheList(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $client->request('GET', '<?= $path ?>');

        self::assertResponseIsSuccessful();
    }

    public function testAPlainAccountCannotCreate(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $client->request('GET', '<?= $path ?>/new');

        self::assertResponseStatusCodeSame(403);
    }
<?php if ($canBuild): ?>

    public function testACreationIsSaved(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
<?php foreach ($submittable as $field): if ($field->isRelation() && $field->isRequired()): ?>
        $<?= $field->name ?> = $this->create<?= $field->targetShort() ?>(7);
<?php endif; endforeach; ?>
        $crawler = $client->request('GET', '<?= $path ?>/new');
        self::assertResponseIsSuccessful();

        $client->request('POST', '<?= $path ?>/new', ['<?= $form ?>' => [
<?php $payload(false); ?>
            '_token' => $crawler->filter('input[name="<?= $form ?>[_token]"]')->attr('value'),
        ]]);

        self::assertResponseRedirects();
        self::assertSame(1, self::getContainer()->get(EntityManagerInterface::class)->getRepository(<?= $entity->short ?>::class)->count([]));
    }
<?php if ([] !== $guarded): ?>

    public function testABlankRequiredFieldIsRefusedAndSaysWhy(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
<?php foreach ($submittable as $field): if ($field->isRelation() && $field->isRequired()): ?>
        $<?= $field->name ?> = $this->create<?= $field->targetShort() ?>(7);
<?php endif; endforeach; ?>
        $crawler = $client->request('GET', '<?= $path ?>/new');

        $client->request('POST', '<?= $path ?>/new', ['<?= $form ?>' => [
<?php $payload(true); ?>
            '_token' => $crawler->filter('input[name="<?= $form ?>[_token]"]')->attr('value'),
        ]]);

        // 422: Symfony's render() says so for a submitted, invalid form.
        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, self::getContainer()->get(EntityManagerInterface::class)->getRepository(<?= $entity->short ?>::class)->count([]));
    }
<?php endif; ?>

    public function testAnAdministratorReadsARecord(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $client->request('GET', '<?= $path ?>/'.$this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>());

        self::assertResponseIsSuccessful();
    }

    public function testAPlainAccountCannotEdit(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $client->request('GET', '<?= $path ?>/'.$this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>().'/edit');

        self::assertResponseStatusCodeSame(403);
    }
<?php if (null !== $edited && null !== $entity->getter($edited)): ?>

    public function testAnEditionIsSaved(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $id = $this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>();

        $crawler = $client->request('GET', '<?= $path ?>/'.$id.'/edit');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="<?= $form ?>"]')->form();
        $form['<?= $form ?>[<?= $edited->name ?>]'] = <?= $samples->submitted($edited, $entity->short, 9) ?>;
        $client->submit($form);

        self::assertResponseRedirects();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        self::assertSame(<?= $samples->submitted($edited, $entity->short, 9) ?>, $entityManager->find(<?= $entity->short ?>::class, $id)?-><?= $entity->getter($edited) ?>());
    }
<?php endif; ?>

    public function testADeletionNeedsItsToken(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $id = $this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>();

        $client->request('POST', '<?= $path ?>/'.$id.'/delete', ['_token' => 'forged']);
        self::assertResponseRedirects('<?= $path ?>');
        self::assertTrue($this->exists($id), 'A forged token deletes nothing.');

        $crawler = $client->request('GET', '<?= $path ?>/'.$id);
        $client->request('POST', '<?= $path ?>/'.$id.'/delete', ['_token' => $crawler->filter('form[action$="/delete"] input[name="_token"]')->attr('value')]);
        self::assertResponseRedirects('<?= $path ?>');
        self::assertFalse($this->exists($id));
    }
<?php endif; ?>

    /**
     * A signed-in account holding this role, on a fresh schema.
     */
    private function signIn(string $role): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
<?php if (null !== $testDatabase): ?>
        <?= substr($testDatabase, (int) strrpos('\\'.$testDatabase, '\\')) ?>::reset($entityManager);
<?php else: ?>
        $schemaTool = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        // dropDatabase(), not dropSchema(): on a persistent test database, dropSchema() leaves the tables
        // it cannot match to the mapping, and createSchema() then fails on « table already exists ».
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($metadata);
<?php endif; ?>

<?= $account->create('$user', "uniqid('crud', false).'@example.test'", '[$role]', $account->tenantSetter($entity, $canBuild)) ?>
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'correct-horse-battery'));
        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);

        return $client;
    }
<?php if ($canBuild): ?>

    private function exists(?int $id): bool
    {
        if (null === $id) {
            return false;
        }

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $row = $entityManager->find(<?= $entity->short ?>::class, $id);

        return null !== $row<?= $entity->isSoftDeletable() ? ' && !$row->isDeleted()' : '' ?>;
    }
<?= $rows->methods($entity) ?><?= "\n" ?>
<?php endif; ?>
}
