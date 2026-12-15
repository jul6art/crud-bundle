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
$user = $paths->className((string) ($options['user_class'] ?? '{root}\\Entity\\User'));
$tenant = $entity->tenant();
// The account is built with the setters its class has: a project's User is not the skeleton's.
$accountSetters = array_filter([
    'setEmail' => "uniqid('crud', false).'@example.test'",
    'setFirstName' => "'Ada'",
    'setLastName' => "'Lovelace'",
    'setRoles' => "['ROLE_ADMIN']",
    'setIsActive' => 'true',
], static fn (string $value, string $method): bool => method_exists($user, $method), \ARRAY_FILTER_USE_BOTH);
$accountTenant = null !== $tenant && $canBuild && method_exists($user, 'set'.ucfirst($tenant->name)) ? 'set'.ucfirst($tenant->name) : null;
$values = implode(' ', array_filter(array_map(static fn ($field): ?string => $samples->submitted($field, $entity->short, 2), $submittable)));
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    $user,
    $codes['fqcn'],
    'Doctrine\ORM\EntityManagerInterface',
    null === $testDatabase ? 'Doctrine\ORM\Tools\SchemaTool' : $testDatabase,
    'Jul6Art\AclBundle\Doctrine\DoctrinePermissionStore',
    'PHPUnit\Framework\Attributes\CoversNothing',
    'Symfony\Bundle\FrameworkBundle\KernelBrowser',
    'Symfony\Bundle\FrameworkBundle\Test\WebTestCase',
    'Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface',
    str_contains($values, 'Clock::') ? 'Jul6Art\CoreBundle\Util\Clock' : null,
    ...($canBuild ? $rows->classes($entity) : []),
    ...array_map(static fn ($field): string => (string) ($field->enum ?? $field->target), array_filter($submittable, static fn ($field): bool => null !== $field->enum || ($field->isRelation() && $field->isRequired()))),
) ?>

/**
 * The screens of <?= $entity->short ?>, each route both ways: without an account, without its
 * permission code, with it.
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

    public function testTheListIsClosedWithoutTheReadCode(): void
    {
        $client = $this->signIn([]);
        $client->request('GET', '<?= $path ?>');

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheListOpensWithTheReadCode(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ]);
        $crawler = $client->request('GET', '<?= $path ?>');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('table[data-core--datatable-columns-value]'), 'The datatable is drawn.');
    }

    public function testTheCollectionIsClosedWithoutTheReadCode(): void
    {
        $client = $this->signIn([]);
        $client->request('GET', '/api/<?= $entity->pluralSnake ?>', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheCollectionOpensWithTheReadCode(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ]);
        $client->request('GET', '/api/<?= $entity->pluralSnake ?>', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseIsSuccessful();
    }

    public function testTheCreationIsClosedWithoutTheCreateCode(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ]);
        $client->request('GET', '<?= $path ?>/new');

        self::assertResponseStatusCodeSame(403);
    }
<?php if ($canBuild): ?>

    public function testACreationIsSaved(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ, <?= $codes['short'] ?>::<?= $entity->upper ?>_CREATE]);
<?php foreach ($submittable as $field): if ($field->isRelation() && $field->isRequired()): ?>
        $<?= $field->name ?> = $this->create<?= $field->targetShort() ?>(7);
<?php endif; endforeach; ?>
        $crawler = $client->request('GET', '<?= $path ?>/new');
        self::assertResponseIsSuccessful();

        $client->request('POST', '<?= $path ?>/new', ['<?= $form ?>' => [
<?php $payload = static function (bool $blank) use ($submittable, $samples, $entity, $guardedNames): void {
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
}; $payload(false); ?>
            '_token' => $crawler->filter('input[name="<?= $form ?>[_token]"]')->attr('value'),
        ]]);

        self::assertResponseRedirects();
        self::assertSame(1, self::getContainer()->get(EntityManagerInterface::class)->getRepository(<?= $entity->short ?>::class)->count([]));
    }
<?php if ([] !== $guarded): ?>

    public function testABlankRequiredFieldIsRefusedAndSaysWhy(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ, <?= $codes['short'] ?>::<?= $entity->upper ?>_CREATE]);
<?php foreach ($submittable as $field): if ($field->isRelation() && $field->isRequired()): ?>
        $<?= $field->name ?> = $this->create<?= $field->targetShort() ?>(7);
<?php endif; endforeach; ?>
        $crawler = $client->request('GET', '<?= $path ?>/new');

        $client->request('POST', '<?= $path ?>/new', ['<?= $form ?>' => [
<?php $payload(true); ?>
            '_token' => $crawler->filter('input[name="<?= $form ?>[_token]"]')->attr('value'),
        ]]);

        // 422: Symfony's render() says so for a submitted, invalid form; the theme says why.
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.form-error');
        self::assertSame(0, self::getContainer()->get(EntityManagerInterface::class)->getRepository(<?= $entity->short ?>::class)->count([]));
    }
<?php endif; ?>

    public function testTheRecordIsClosedWithoutTheReadCode(): void
    {
        $client = $this->signIn([]);
        $client->request('GET', '<?= $path ?>/'.$this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>());

        self::assertResponseStatusCodeSame(403);
    }

    public function testTheRecordOpensWithTheReadCode(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ]);
        $client->request('GET', '<?= $path ?>/'.$this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>());

        self::assertResponseIsSuccessful();
    }
<?php if (null !== $edited && null !== $entity->getter($edited)): ?>

    public function testAnEditionIsSaved(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ, <?= $codes['short'] ?>::<?= $entity->upper ?>_UPDATE]);
        $<?= $entity->var ?> = $this->create<?= $entity->short ?>();
        $id = $<?= $entity->var ?>->get<?= ucfirst($entity->identifier) ?>();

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
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ, <?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE]);
        $id = $this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>();

        $client->request('POST', '<?= $path ?>/'.$id.'/delete', ['_token' => 'forged']);
        self::assertResponseRedirects('<?= $path ?>');
        self::assertTrue($this->exists($id), 'A forged token deletes nothing.');

        $crawler = $client->request('GET', '<?= $path ?>/'.$id);
        $client->request('POST', '<?= $path ?>/'.$id.'/delete', ['_token' => $crawler->filter('form[action$="/delete"] input[name="_token"]')->attr('value')]);
        self::assertResponseRedirects('<?= $path ?>');
        self::assertFalse($this->exists($id));
    }

    public function testTheBulkDeletionDeletesTheSelection(): void
    {
        $client = $this->signIn([<?= $codes['short'] ?>::<?= $entity->upper ?>_READ, <?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE]);
        $first = $this->create<?= $entity->short ?>(1)->get<?= ucfirst($entity->identifier) ?>();
        $second = $this->create<?= $entity->short ?>(2)->get<?= ucfirst($entity->identifier) ?>();

        $crawler = $client->request('GET', '<?= $path ?>');
        $token = $crawler->filter('table[data-core--datatable-bulk-csrf-value]')->attr('data-core--datatable-bulk-csrf-value');
        self::assertNotNull($token, 'The CSRF partial of the table is included INSIDE the <table> tag.');

        $client->request('POST', '<?= $path ?>/bulk-delete', ['ids' => [$first, $second], '_token' => $token]);

        self::assertResponseRedirects('<?= $path ?>');
        self::assertFalse($this->exists($first));
        self::assertFalse($this->exists($second));
    }
<?php endif; ?>

    /**
     * A signed-in administrator holding these codes and no other of this entity.
     *
     * @param list<string> $codes
     */
    private function signIn(array $codes): KernelBrowser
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

        $user = new <?= substr($user, (int) strrpos('\\'.$user, '\\')) ?>();
<?php foreach ($accountSetters as $method => $value): ?>
        $user-><?= $method ?>(<?= $value ?>);
<?php endforeach; ?>
<?php if (null !== $accountTenant): ?>
        // The account belongs to the tenant of the test's rows: a tenant filter would hide them otherwise.
        $user-><?= $accountTenant ?>($this->tenant());
<?php endif; ?>
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'correct-horse-battery'));
        $entityManager->persist($user);
        $entityManager->flush();

        $this->grant($codes);
        $client->loginUser($user);

        return $client;
    }

    /**
     * @param list<string> $codes
     */
    private function grant(array $codes): void
    {
        $store = self::getContainer()->get(DoctrinePermissionStore::class);
        foreach ($codes as $code) {
            $store->grantToRole('ROLE_ADMIN', $code, null);
        }

        self::getContainer()->get(EntityManagerInterface::class)->flush();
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
