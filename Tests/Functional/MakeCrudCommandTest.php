<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Functional;

use Doctrine\Persistence\ManagerRegistry;
use Jul6Art\CrudBundle\Command\MakeCrudCommand;
use Jul6Art\CrudBundle\Generation\Planner;
use Jul6Art\CrudBundle\Tests\Fixtures\Account\Member;
use Jul6Art\CrudBundle\Tests\Fixtures\Entity\Company;
use Jul6Art\CrudBundle\Tests\Fixtures\Entity\Contact;
use Jul6Art\CrudBundle\Tests\Fixtures\Support\Accounts;
use Jul6Art\CrudBundle\Tests\Fixtures\Support\TestDatabase;
use Jul6Art\CrudBundle\Tests\Support\Sandbox;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * The command end to end, in a sandbox project: every preset of the bundle, every brick switched
 * on, for an entity holding every kind of field and a required relation. What is written must read
 * back — the planner refuses otherwise — and a second run writes nothing.
 *
 * This proves the templates render valid code for any mapping. That the code passes a project's
 * gate is proven elsewhere: the bundle's README says how (a project generated per mode, `make qa`).
 */
#[CoversClass(MakeCrudCommand::class)]
#[CoversClass(Planner::class)]
final class MakeCrudCommandTest extends AbstractFunctionalTestCase
{
    private Sandbox $sandbox;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = new Sandbox();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->sandbox->remove();
        parent::tearDown();
    }

    #[DataProvider('modes')]
    public function testEveryBrickOfAModeRendersCodeThatReadsBack(string $mode): void
    {
        $tester = $this->command(['mode' => $mode]);
        $with = ['manager,factory,event,entity_listener,event_listener,voter,voter_test'.('backoffice' === $mode ? ',export' : '')];

        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => Company::class, '--with' => $with], ['interactive' => false]), $tester->getDisplay());
        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => Contact::class, '--with' => $with], ['interactive' => false]), $tester->getDisplay());

        $parser = new ParserFactory()->createForNewestSupportedVersion();
        $files = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->sandbox->dir.'/src', \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file instanceof \SplFileInfo && 'php' === $file->getExtension()) {
                $parser->parse((string) file_get_contents($file->getPathname()));
                ++$files;
            }
        }

        self::assertGreaterThan(3, $files);
        self::assertStringContainsString('created', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function modes(): iterable
    {
        foreach (['backoffice', 'api-platform', 'web', 'admin', 'api'] as $mode) {
            yield $mode => [$mode];
        }
    }

    public function testASecondRunWritesNothingAndSaysSo(): void
    {
        $tester = $this->command(['mode' => 'web']);
        $tester->execute(['entity' => 'Company'], ['interactive' => false]);
        $first = $this->sandbox->read('src/Controller/Admin/CompanyController.php');

        $tester->execute(['entity' => 'Company'], ['interactive' => false]);

        self::assertStringContainsString('Nothing to write', $tester->getDisplay());
        self::assertSame($first, $this->sandbox->read('src/Controller/Admin/CompanyController.php'));
    }

    public function testADryRunWritesNothing(): void
    {
        $tester = $this->command(['mode' => 'backoffice']);

        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact', '--dry-run' => true, '--print' => true], ['interactive' => false]));
        self::assertStringContainsString('Dry run', $tester->getDisplay());
        self::assertStringContainsString('final class ContactDataTableConfigProvider', $tester->getDisplay(), '--print shows the files.');
        self::assertFalse($this->sandbox->has('src/DataTable/ContactDataTableConfigProvider.php'));
    }

    public function testTheAdditionsLandInTheFilesTheyTarget(): void
    {
        $tester = $this->command(['mode' => 'backoffice']);
        $tester->execute(['entity' => 'Contact'], ['interactive' => false]);

        self::assertStringContainsString("public const string CONTACT_READ = 'contact:read';", $this->sandbox->read('src/Security/PermissionCodes.php'));
        self::assertStringContainsString('#[ApiResource(', $this->sandbox->read('fixtures/Entity/Contact.php'));
        self::assertStringContainsString("contact.flash.created: 'L''enregistrement a été créé.'", $this->sandbox->read('translations/messages.fr.yaml'));
        self::assertStringStartsWith('# Les messages.', $this->sandbox->read('translations/messages.fr.yaml'), 'The comments of the catalogue are kept.');
        self::assertStringContainsString('Snippet to paste', $tester->getDisplay(), 'The role defaults are a policy: shown, not written.');
    }

    /**
     * superp keeps its catalogue in App\Core\Security: a project names it once, in `crud.options`.
     */
    public function testThePermissionCodesLiveWhereTheProjectKeepsThem(): void
    {
        new Filesystem()->dumpFile($this->sandbox->dir.'/src/Access/Codes.php', "<?php\n\nnamespace App\\Access;\n\nfinal class Codes\n{\n}\n");
        $tester = $this->command(['mode' => 'backoffice', 'options' => ['permission_codes' => '{root}\\Access\\Codes']]);

        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact'], ['interactive' => false]), $tester->getDisplay());

        self::assertStringContainsString("public const string CONTACT_READ = 'contact:read';", $this->sandbox->read('src/Access/Codes.php'));
        $controller = $this->sandbox->read('src/Controller/Admin/ContactController.php');
        self::assertStringContainsString('use App\Access\Codes;', $controller);
        self::assertStringContainsString('#[IsGranted(Codes::CONTACT_READ)]', $controller);
        self::assertStringNotContainsString('PermissionCodes', $controller);
        self::assertStringContainsString("constant('App\\\\Access\\\\Codes::CONTACT_CREATE')", $this->sandbox->read('templates/admin/contact/index.html.twig'));
    }

    /**
     * superp exposes its entities its own way: a second #[ApiResource] would publish the same
     * paths twice. API Platform's metadata decides, not the class's attributes alone.
     */
    public function testAnEntityAlreadyExposedByApiPlatformIsLeftAsItIs(): void
    {
        $metadata = new class {
            /**
             * @return list<string>
             */
            public function create(string $class): array
            {
                return str_ends_with($class, '\\Contact') ? ['the resource'] : [];
            }
        };
        $before = $this->sandbox->read('fixtures/Entity/Contact.php');
        $tester = $this->command(['mode' => 'backoffice'], resources: $metadata);

        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact'], ['interactive' => false]), $tester->getDisplay());

        self::assertSame($before, $this->sandbox->read('fixtures/Entity/Contact.php'));
        self::assertStringContainsString('already exposed by API Platform', $tester->getDisplay());
    }

    /**
     * cereezer and superp: every row belongs to an organization, a required column no form writes.
     * The fixtures set it from the loaded rows, the test rows and the signed-in account share ONE
     * tenant, and the account is built with the setters its own class has.
     */
    public function testARequiredTenantIsSetByTheFixturesTheTestsAndTheAccount(): void
    {
        $tester = $this->command(['mode' => 'backoffice', 'tenant' => 'company', 'options' => ['user_class' => Member::class]]);

        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact'], ['interactive' => false]), $tester->getDisplay());

        self::assertStringContainsString('$contact->setCompany($companyChoices[', $this->sandbox->read('src/DataFixtures/ContactFixtures.php'));

        $test = $this->sandbox->read('tests/Controller/Admin/ContactControllerTest.php');
        self::assertStringContainsString('private function tenant(): Company', $test);
        self::assertStringContainsString('$contact->setCompany($this->tenant());', $test);
        self::assertStringContainsString('$user->setCompany($this->tenant());', $test, 'The account belongs to the tenant of the rows.');
        self::assertStringContainsString('$user = new Member();', $test);
        self::assertStringNotContainsString('setFirstName', $test, 'Only the setters the account class has.');

        $controller = $this->sandbox->read('src/Controller/Admin/ContactController.php');
        self::assertStringContainsString('#[CurrentUser] Member $actor', $controller);
        self::assertStringContainsString('$company = $actor->getCompany();', $controller);
    }

    /**
     * devinthecode signs in with its own account, App\\Modules\\Account\\Entity\\User, in api-platform mode:
     * every mode builds the account of `user_class` with the setters it has, and names its roles as the
     * class does. auth-bundle's User, the default, keeps its UserFactory.
     */
    public function testEveryModeSignsInWithTheProjectsAccount(): void
    {
        foreach (['api-platform' => 'tests/Api/ContactApiTest.php', 'web' => 'tests/Controller/Admin/ContactControllerTest.php', 'admin' => 'tests/Controller/Admin/ContactCrudControllerTest.php', 'api' => 'tests/Controller/ContactApiTest.php'] as $mode => $file) {
            $this->sandbox->remove();
            $this->sandbox = new Sandbox();
            $tester = $this->command(['mode' => $mode, 'options' => ['user_class' => Member::class]]);
            self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact'], ['interactive' => false]), $tester->getDisplay());

            $test = $this->sandbox->read($file);
            self::assertStringContainsString('$user = new Member();', $test, $mode);
            self::assertStringContainsString('$user->setRoles([$role]);', $test, $mode);
            self::assertStringContainsString("signIn('ROLE_", $test, $mode.': Member has no role constants.');
            self::assertStringNotContainsString('UserFactory', $test, $mode);
            self::assertStringNotContainsString('setFirstName', $test, $mode);

            $this->sandbox->remove();
            $this->sandbox = new Sandbox();
            $tester = $this->command(['mode' => $mode]);
            $tester->execute(['entity' => 'Contact'], ['interactive' => false]);
            $test = $this->sandbox->read($file);
            self::assertStringContainsString('$user = UserFactory::create()->setEmail(', $test, $mode);
            self::assertStringContainsString('signIn(User::ROLE_', $test, $mode);
            self::assertStringContainsString('use Jul6Art\\AuthBundle\\Factory\\UserFactory;', $test, $mode);
        }
    }

    /**
     * devingame and devinthedocs: an account reaches a screen only with a second factor (and a confirmed
     * e-mail), which their Accounts::ready() gives. The generated tests make their account ready the
     * same way — last, after its tenant — and never call a ready() that does not take that account.
     */
    public function testTheAccountGoesThroughTheProjectsReadyHelper(): void
    {
        $tester = $this->command(['mode' => 'backoffice', 'tenant' => 'company', 'options' => ['user_class' => Member::class, 'account_ready' => Accounts::class]]);
        self::assertSame(Command::SUCCESS, $tester->execute(['entity' => 'Contact'], ['interactive' => false]), $tester->getDisplay());

        $test = $this->sandbox->read('tests/Controller/Admin/ContactControllerTest.php');
        self::assertStringContainsString('use '.Accounts::class.';', $test);
        self::assertMatchesRegularExpression('/setCompany\(\$this->tenant\(\)\);\n.*\n\s+Accounts::ready\(\$user\);/', $test, 'ready() comes last, after the tenant.');

        $this->sandbox->remove();
        $this->sandbox = new Sandbox();
        $tester = $this->command(['mode' => 'web', 'options' => ['account_ready' => Accounts::class]]);
        $tester->execute(['entity' => 'Contact'], ['interactive' => false]);
        self::assertStringNotContainsString('Accounts::ready', $this->sandbox->read('tests/Controller/Admin/ContactControllerTest.php'), "auth-bundle's User is no Member: ready() would not take it.");
    }

    /**
     * cereezer: dropSchema() leaves the tables it cannot match on a persistent database, and the next
     * createSchema() fails on « table already exists ».
     */
    public function testTheGeneratedTestsResetTheWholeDatabase(): void
    {
        foreach (['backoffice' => 'tests/Controller/Admin/ContactControllerTest.php', 'api-platform' => 'tests/Api/ContactApiTest.php', 'web' => 'tests/Controller/Admin/ContactControllerTest.php'] as $mode => $file) {
            $this->sandbox->remove();
            $this->sandbox = new Sandbox();
            $tester = $this->command(['mode' => $mode]);
            $tester->execute(['entity' => 'Contact'], ['interactive' => false]);

            $test = $this->sandbox->read($file);
            self::assertStringContainsString('$schemaTool->dropDatabase();', $test, $mode);
            self::assertStringNotContainsString('->dropSchema(', $test, $mode);
        }
    }

    /**
     * cegeta, cereezer, devingame, devinthedocs: the project resets its test database its own way, one
     * schema per process then only the tables filled. The generated tests call it rather than lay the
     * schema again for every test.
     */
    public function testTheGeneratedTestsUseTheProjectsOwnReset(): void
    {
        foreach (['backoffice' => 'tests/Controller/Admin/ContactControllerTest.php', 'api-platform' => 'tests/Api/ContactApiTest.php', 'web' => 'tests/Controller/Admin/ContactControllerTest.php'] as $mode => $file) {
            $this->sandbox->remove();
            $this->sandbox = new Sandbox();
            $tester = $this->command(['mode' => $mode, 'options' => ['test_database' => TestDatabase::class]]);
            $tester->execute(['entity' => 'Contact'], ['interactive' => false]);

            $test = $this->sandbox->read($file);
            self::assertStringContainsString('TestDatabase::reset($entityManager);', $test, $mode);
            self::assertStringContainsString('use '.TestDatabase::class.';', $test, $mode);
            self::assertStringNotContainsString('SchemaTool', $test, $mode);
        }
    }

    /**
     * The role snippet points where the project keeps its table of roles: next to its codes.
     */
    public function testTheRoleSnippetFollowsThePermissionCodes(): void
    {
        new Filesystem()->dumpFile($this->sandbox->dir.'/src/Access/Codes.php', "<?php\n\nnamespace App\\Access;\n\nfinal class Codes\n{\n}\n");
        $tester = $this->command(['mode' => 'backoffice', 'options' => ['permission_codes' => '{root}\\Access\\Codes']]);
        $tester->execute(['entity' => 'Contact', '--dry-run' => true], ['interactive' => false]);

        self::assertStringContainsString('Snippet to paste · src/Access/DefaultRolePermissions.php', $tester->getDisplay());
        self::assertStringContainsString('In DefaultRolePermissions::map()', $tester->getDisplay());
    }

    public function testAnUnknownBrickIsRefusedNamingTheBricks(): void
    {
        $tester = $this->command(['mode' => 'web']);

        self::assertSame(Command::FAILURE, $tester->execute(['entity' => 'Contact', '--with' => ['nowhere']], ['interactive' => false]));
        self::assertStringContainsString('no brick or group "nowhere"', $tester->getDisplay());
    }

    public function testAGroupCommandGeneratesItsGroupOnly(): void
    {
        $tester = $this->command(['mode' => 'web'], 'voter');
        $tester->execute(['entity' => 'Contact'], ['interactive' => false]);

        self::assertTrue($this->sandbox->has('src/Security/Voter/ContactVoter.php'));
        self::assertFalse($this->sandbox->has('src/Controller/Admin/ContactController.php'));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function command(array $config, ?string $group = null, ?object $resources = null): CommandTester
    {
        $container = $this->boot(withOrm: true);
        $registry = $container->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);

        return new CommandTester(new MakeCrudCommand(
            $registry,
            $this->twig(),
            [...$config, 'fix_style' => false],
            $this->sandbox->dir,
            ['fr', 'en'],
            'fr',
            $group,
            $resources,
        ));
    }

    /**
     * A Twig environment that knows the tags the templates use and accepts any function, filter
     * or test: the application's own environment knows them all, this one only reads the syntax.
     */
    private function twig(): Environment
    {
        $twig = new Environment(new ArrayLoader());
        $twig->addExtension(new TranslationExtension());
        $twig->registerUndefinedFunctionCallback(static fn (string $name): TwigFunction => new TwigFunction($name, static fn (): null => null));
        $twig->registerUndefinedFilterCallback(static fn (string $name): TwigFilter => new TwigFilter($name, static fn (): null => null));
        $twig->registerUndefinedTestCallback(static fn (string $name): TwigTest => new TwigTest($name, static fn (): bool => true));

        return $twig;
    }
}
