<?php
$canBuild = $rows->canBuild($entity);
$route = 'admin_'.$entity->snake;
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of(
    'Doctrine\ORM\EntityManagerInterface',
    'Doctrine\ORM\Tools\SchemaTool',
    'Jul6Art\AuthBundle\Entity\User',
    'Jul6Art\AuthBundle\Factory\UserFactory',
    'PHPUnit\Framework\Attributes\CoversNothing',
    'Symfony\Bundle\FrameworkBundle\KernelBrowser',
    'Symfony\Bundle\FrameworkBundle\Test\WebTestCase',
    'Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface',
    'Symfony\Component\Routing\Generator\UrlGeneratorInterface',
    ...($canBuild ? $rows->classes($entity) : []),
) ?>

/**
 * The EasyAdmin pages of <?= $entity->short ?>: kept from a visitor and from a plain account,
 * opened to an administrator — the permissions <?= $classes->short('crud_controller') ?> names.
 */
#[CoversNothing]
final class <?= $class_name ?> extends WebTestCase
{
    public function testTheListIsClosedWithoutAnAccount(): void
    {
        $client = self::createClient();
        $client->request('GET', $this->url('index'));

        self::assertResponseRedirects();
    }

    public function testAPlainAccountIsKeptOut(): void
    {
        $client = $this->signIn(User::ROLE_USER);
        $client->request('GET', $this->url('index'));

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnAdministratorOpensTheListAndTheCreation(): void
    {
        $client = $this->signIn(User::ROLE_ADMIN);

        $client->request('GET', $this->url('index'));
        self::assertResponseIsSuccessful();

        $client->request('GET', $this->url('new'));
        self::assertResponseIsSuccessful();
    }
<?php if ($canBuild): ?>

    public function testAnAdministratorOpensARecordAndItsEdition(): void
    {
        $client = $this->signIn(User::ROLE_ADMIN);
        $id = $this->create<?= $entity->short ?>()->get<?= ucfirst($entity->identifier) ?>();

        $client->request('GET', $this->url('detail', ['entityId' => $id]));
        self::assertResponseIsSuccessful();

        $client->request('GET', $this->url('edit', ['entityId' => $id]));
        self::assertResponseIsSuccessful();
    }
<?php endif; ?>

    /**
     * @param array<string, int|string|null> $parameters
     */
    private function url(string $action, array $parameters = []): string
    {
        return self::getContainer()->get(UrlGeneratorInterface::class)->generate('<?= $route ?>_'.$action, $parameters);
    }

    /**
     * A signed-in account holding this role, on a fresh schema.
     */
    private function signIn(string $role): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $user = UserFactory::create()->setEmail(uniqid('crud', false).'@example.test')->setRoles([$role]);
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'correct-horse-battery'));
        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);

        return $client;
    }
<?php if ($canBuild): ?>
<?= $rows->methods($entity) ?><?= "\n" ?>
<?php endif; ?>
}
