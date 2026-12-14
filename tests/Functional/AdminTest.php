<?php

namespace App\Tests\Functional;

use App\Entity\Admin\Moderator;
use App\Entity\Admin\OrganisationUser;
use App\Entity\IssueCategory;
use App\Entity\Organisation;
use App\Entity\User;

final class AdminTest extends AppWebTestCase
{
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/');

        self::assertResponseRedirects('/admin/login');
    }

    public function testLoginPageLinksToForgotPassword(): void
    {
        $crawler = $this->client->request('GET', '/admin/login');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('a[href="/reset-password"]'));
    }

    public function testModeratorCanLogIn(): void
    {
        $this->createModerator('moderateur@velo-cite.org');

        $this->adminLogin('moderateur@velo-cite.org');

        self::assertResponseRedirects('/admin/');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testLoginWithWrongPasswordFails(): void
    {
        $this->createModerator('moderateur@velo-cite.org');

        $this->adminLogin('moderateur@velo-cite.org', 'mauvais');

        self::assertResponseRedirects('/admin/login');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testFrontUserCannotLogIntoAdmin(): void
    {
        $this->createUser('cycliste@example.com');

        $this->adminLogin('cycliste@example.com');

        self::assertResponseRedirects('/admin/login');
    }

    /**
     * @dataProvider moderatorPages
     */
    public function testModeratorCanBrowseAdminPages(string $url): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }

    public static function moderatorPages(): iterable
    {
        yield 'dashboard' => ['/admin/'];
        yield 'cyclofiches' => ['/admin/issue'];
        yield 'utilisateurs' => ['/admin/user'];
        yield 'nouvel utilisateur' => ['/admin/user/new'];
        yield 'organisations' => ['/admin/organisation'];
        yield 'nouvelle organisation' => ['/admin/organisation/new'];
        yield 'catégories' => ['/admin/category'];
        yield 'nouvelle catégorie' => ['/admin/category/new'];
        yield 'modérateurs' => ['/admin/moderator'];
        yield 'nouveau modérateur' => ['/admin/moderator/new'];
    }

    public function testOrganisationUserCanOnlyAccessIssues(): void
    {
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('GET', '/admin/issue');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/moderator');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/admin/user');
        self::assertResponseStatusCodeSame(403);
    }

    public function testCreatingModeratorSendsWelcomeEmail(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/moderator/new');
        $this->client->submit($crawler->selectButton('Créer le modérateur')->form([
            'moderator[email]' => 'nouveau-modo@velo-cite.org',
            'moderator[firstname]' => 'Nouveau',
            'moderator[lastname]' => 'Modo',
            'moderator[phone]' => '0601020304',
        ]));

        self::assertResponseRedirects('/admin/moderator');
        self::assertNotNull($this->em->getRepository(Moderator::class)->findOneBy(['email' => 'nouveau-modo@velo-cite.org']));
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'nouveau-modo@velo-cite.org');
        self::assertEmailHtmlBodyContains($email, '/reset-password');
    }

    public function testAddingUserToOrganisationSendsWelcomeEmail(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $organisation = $this->createOrganisation('Gironde');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/organisation/user/'.$organisation->getId().'/new');
        $this->client->submit($crawler->selectButton("Ajouter l'agent")->form([
            'organisation_user_added[email]' => 'agent@gironde.fr',
            'organisation_user_added[firstname]' => 'Agent',
            'organisation_user_added[lastname]' => 'Gironde',
        ]));

        self::assertResponseRedirects('/admin/organisation/'.$organisation->getId());
        self::assertNotNull($this->em->getRepository(OrganisationUser::class)->findOneBy(['email' => 'agent@gironde.fr']));
        self::assertEmailCount(1);
        self::assertEmailHtmlBodyContains(self::getMailerMessage(), '/reset-password');
    }

    public function testModeratorCanCreateUser(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/user/new');
        $this->client->submit($crawler->selectButton("Créer l'utilisateur")->form([
            'user[email]' => 'cree-par-admin@example.com',
            'user[firstname]' => 'Jeanne',
            'user[lastname]' => 'Vélo',
            'user[phone]' => '0601020304',
        ]));

        self::assertResponseRedirects('/admin/user');
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'cree-par-admin@example.com']);
        self::assertNotNull($user);

        $this->client->request('GET', '/admin/user/'.$user->getId());
        self::assertResponseIsSuccessful();
    }

    public function testOrganisationCrud(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/organisation/new');
        $this->client->submit($crawler->selectButton("Créer l'organisation")->form(['organisation[libelle]' => 'Mérignac']));
        self::assertResponseRedirects('/admin/organisation');

        $organisation = $this->em->getRepository(Organisation::class)->findOneBy(['libelle' => 'Mérignac']);
        self::assertNotNull($organisation);

        $this->client->request('GET', '/admin/organisation/'.$organisation->getId());
        self::assertResponseIsSuccessful();

        $crawler = $this->client->request('GET', '/admin/organisation/'.$organisation->getId().'/edit');
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['organisation[libelle]' => 'Pessac']));
        self::assertResponseRedirects('/admin/organisation');
        self::assertSame('Pessac', $this->reload($organisation)->getLibelle());

        $crawler = $this->client->request('GET', '/admin/organisation/'.$organisation->getId().'/edit');
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/admin/organisation');
        self::assertSame(0, $this->em->getRepository(Organisation::class)->count([]));
    }

    public function testModeratorCanCreateCategory(): void
    {
        $this->createModerator('moderateur@velo-cite.org');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/category/new');
        $this->client->submit($crawler->selectButton('Créer la catégorie')->form(['issue_category_created[libelle]' => 'Éclairage']));

        self::assertResponseRedirects('/admin/category');
        self::assertNotNull($this->em->getRepository(IssueCategory::class)->findOneBy(['libelle' => 'Éclairage']));
    }

    public function testOrganisationUserCannotModerateIssue(): void
    {
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');
        $issue = $this->createIssue();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('GET', '/admin/issue/'.$issue->getId().'/transition/transmit');

        self::assertResponseRedirects('/admin/issue/'.$issue->getId());
        self::assertSame('pending', $this->reload($issue)->getState());
    }
}
