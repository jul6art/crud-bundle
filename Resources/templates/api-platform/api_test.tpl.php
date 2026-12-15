<?php
$testDatabase = $paths->className((string) ($options['test_database'] ?? '{root}\\Tests\\Support\\TestDatabase'));
// The project's own reset of the test database, when it has one: it knows its database better than SchemaTool.
$testDatabase = class_exists($testDatabase) && method_exists($testDatabase, 'reset') ? $testDatabase : null;
$path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralSnake; // API Platform's own path segment
$canBuild = $rows->canBuild($entity);
$v = $classes->short('voter');
$writable = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field) && !$field->isCollection && (!$field->isRelation() || $field->isTargetResource())));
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
$guarded = array_values(array_filter($writable, static fn ($field): bool => $field->isRequired() && \in_array($field->kind, ['string', 'email', 'url', 'phone', 'text'], true) && $constrained($field)));
$body = static function (bool $blank) use ($writable, $samples, $entity, $guarded): string {
    $lines = [];
    foreach ($writable as $field) {
        if ($field->isRelation()) {
            if ($field->isRequired()) {
                $lines[] = "            '".$field->name."' => \$this->iri(\$this->create".$field->targetShort().'(7)),';
            }
            continue;
        }
        $value = $blank && \in_array($field, $guarded, true) ? "''" : $samples->json($field, $entity->short, 2);
        if (null !== $value) {
            $lines[] = "            '".$field->name."' => ".$value.',';
        }
    }

    return implode("\n", $lines);
};
$values = $body(false);
$edited = array_values(array_filter($writable, static fn ($field): bool => \in_array($field->kind, ['string', 'email', 'url', 'phone', 'text'], true)))[0] ?? null;
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    'ApiPlatform\Metadata\IriConverterInterface',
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
    ...array_map(static fn ($field): string => (string) $field->enum, array_filter($writable, static fn ($field): bool => null !== $field->enum)),
) ?>

/**
 * The API of <?= $entity->short ?>, each operation both ways: without a token, refused to a plain
 * account when it asks more, granted to its role — the decisions of <?= $v ?>.
 */
#[CoversNothing]
final class <?= $class_name ?> extends WebTestCase
{
    private const string PASSWORD = 'correct-horse-battery';

    public function testTheCollectionNeedsAToken(): void
    {
        $client = self::createClient();
        $client->request('GET', '<?= $path ?>', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAnyAccountReadsTheCollection(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $this->call($client, 'GET', '<?= $path ?>');

        self::assertResponseIsSuccessful();
    }

    public function testAPlainAccountCannotCreate(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $this->call($client, 'POST', '<?= $path ?>', []);

        self::assertResponseStatusCodeSame(403);
    }
<?php if ($canBuild): ?>

    public function testAnAdministratorCreates(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $this->call($client, 'POST', '<?= $path ?>', [
<?= $values ?><?= "\n" ?>
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame(1, self::getContainer()->get(EntityManagerInterface::class)->getRepository(<?= $entity->short ?>::class)->count([]));
    }
<?php if ([] !== $guarded): ?>

    public function testABlankRequiredFieldIsRefusedNamingIt(): void
    {
        $client = $this->signIn(<?= $account->role('ADMIN') ?>);
        $this->call($client, 'POST', '<?= $path ?>', [
<?= $body(true) ?><?= "\n" ?>
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('<?= $guarded[0]->name ?>', (string) $client->getResponse()->getContent());
    }
<?php endif; ?>

    public function testAnyAccountReadsARow(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $this->call($client, 'GET', $this->iri($this->create<?= $entity->short ?>()));

        self::assertResponseIsSuccessful();
    }
<?php if (null !== $edited && null !== $entity->getter($edited)): ?>

    public function testOnlyAnAdministratorEdits(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $iri = $this->iri($this->create<?= $entity->short ?>());

        $this->call($client, 'PATCH', $iri, ['<?= $edited->name ?>' => <?= $samples->json($edited, $entity->short, 9) ?>]);
        self::assertResponseStatusCodeSame(403);

        $client = $this->signIn(<?= $account->role('ADMIN') ?>, keepSchema: true);
        $this->call($client, 'PATCH', $iri, ['<?= $edited->name ?>' => <?= $samples->json($edited, $entity->short, 9) ?>]);
        self::assertResponseIsSuccessful();
    }
<?php endif; ?>

    public function testOnlyAnAdministratorDeletes(): void
    {
        $client = $this->signIn(<?= $account->role('USER') ?>);
        $iri = $this->iri($this->create<?= $entity->short ?>());

        $this->call($client, 'DELETE', $iri);
        self::assertResponseStatusCodeSame(403);

        $client = $this->signIn(<?= $account->role('ADMIN') ?>, keepSchema: true);
        $this->call($client, 'DELETE', $iri);
        self::assertResponseStatusCodeSame(204);
    }
<?php endif; ?>

    /**
     * A client carrying the JWT of a new account holding this role, obtained from /api/login as a
     * real client would.
     */
    private function signIn(string $role, bool $keepSchema = false): KernelBrowser
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->disableReboot();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        if (!$keepSchema) {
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
        }

        $email = uniqid('crud', false).'@example.test';
<?= $account->create('$user', "\$email", '[$role]', $account->tenantSetter($entity, $canBuild)) ?>
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $entityManager->persist($user);
        $entityManager->flush();

        $client->request('POST', '/api/login', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], content: json_encode(['email' => $email, 'password' => self::PASSWORD], \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $answer = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);
        self::assertIsString($answer['token'] ?? null);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$answer['token']);

        return $client;
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function call(KernelBrowser $client, string $method, string $uri, ?array $body = null): void
    {
        $client->request($method, $uri, server: [
            'HTTP_ACCEPT' => 'application/ld+json',
            'CONTENT_TYPE' => 'PATCH' === $method ? 'application/merge-patch+json' : 'application/ld+json',
        ], content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
    }
<?php if ($canBuild): ?>

    private function iri(object $resource): string
    {
        return (string) self::getContainer()->get(IriConverterInterface::class)->getIriFromResource($resource);
    }
<?= $rows->methods($entity) ?><?= "\n" ?>
<?php endif; ?>
}
