<?php

namespace App\Tests\Functional;

use App\Entity\Admin\Moderator;
use App\Entity\Admin\OrganisationUser;
use App\Entity\Issue;
use App\Entity\IssueCategory;
use App\Entity\Organisation;
use App\Entity\User;
use App\Model\Admin\ModeratorCreated;
use App\Model\Admin\OrganisationUserAdded;
use App\Model\Issue\IssueCreated;
use App\Model\User\UserRegistered;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class AppWebTestCase extends WebTestCase
{
    protected const PASSWORD = 'Velo-Cite-2026!Bordeaux';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        (new ORMPurger($this->em))->purge();
    }

    protected function createUser(string $email = 'cycliste@example.com', string $password = self::PASSWORD, bool $verified = true): User
    {
        $user = User::register(new UserRegistered($email, 'Jeanne', 'Vélo', '0601020304', $password));
        $user->definePassword($this->hasher()->hashPassword($user, $password));
        if ($verified) {
            $user->confirmeAccount();
        }
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createModerator(string $email = 'moderateur@velo-cite.org', string $password = self::PASSWORD): Moderator
    {
        $moderator = Moderator::create(new ModeratorCreated($email, 'Paul', 'Modo', '0601020304'));
        $moderator->definePassword($this->hasher()->hashPassword($moderator, $password));
        $this->em->persist($moderator);
        $this->em->flush();

        return $moderator;
    }

    protected function createOrganisation(string $libelle = 'Bordeaux Métropole'): Organisation
    {
        $organisation = new Organisation($libelle);
        $this->em->persist($organisation);
        $this->em->flush();

        return $organisation;
    }

    protected function createOrganisationUser(string $email = 'agent@bordeaux-metropole.fr', string $password = self::PASSWORD): OrganisationUser
    {
        $added = new OrganisationUserAdded($this->createOrganisation());
        $added->email = $email;
        $added->firstname = 'Agent';
        $added->lastname = 'Métropole';

        $organisationUser = OrganisationUser::create($added);
        $organisationUser->definePassword($this->hasher()->hashPassword($organisationUser, $password));
        $this->em->persist($organisationUser);
        $this->em->flush();

        return $organisationUser;
    }

    protected function createCategory(string $libelle = 'Chantiers'): IssueCategory
    {
        $category = new IssueCategory($libelle);
        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    protected function createIssue(?IssueCategory $category = null, string $state = 'pending'): Issue
    {
        $created = new IssueCreated();
        $created->category = $category ?? $this->createCategory();
        $created->description = 'Trou dans la piste cyclable';
        $created->location = '44.8378,-0.5792';
        $created->city = 'Bordeaux';
        $created->address = '1 cours Victor Hugo';
        $created->firstname = 'Jeanne';
        $created->lastname = 'Vélo';
        $created->email = 'jeanne@example.com';
        $created->phone = '0601020304';

        $issue = Issue::createFromIssueCreated($created);
        $issue->setState($state);
        $this->em->persist($issue);
        $this->em->flush();

        return $issue;
    }

    /**
     * @param array<string, mixed>|null $data
     */
    protected function jsonRequest(string $method, string $uri, ?array $data = null, ?string $token = null, string $contentType = 'application/json'): array
    {
        $headers = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/ld+json, application/json'];
        if ($token) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $this->client->request($method, $uri, [], [], $headers, null === $data ? null : json_encode($data));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    /**
     * @return array{token: string, refresh_token: string}
     */
    /**
     * Signalement sans compte : clique le lien de confirmation du dernier mail envoyé.
     */
    protected function confirmReportByEmail(): void
    {
        preg_match('#href="([^"]*/signalement/confirmer/[^"]+)"#', (string) self::getMailerMessage()?->getHtmlBody(), $match);
        self::assertNotEmpty($match, 'lien de confirmation du signalement absent du mail');
        $this->client->request('GET', html_entity_decode($match[1]));
        self::assertResponseIsSuccessful();
    }

    protected function apiLogin(string $email, string $password = self::PASSWORD): array
    {
        $data = $this->jsonRequest('POST', '/api/login_check', ['username' => $email, 'password' => $password]);
        self::assertResponseIsSuccessful();

        return $data;
    }

    protected function adminLogin(string $email, string $password = self::PASSWORD): void
    {
        $crawler = $this->client->request('GET', '/admin/login');
        $this->client->submit($crawler->selectButton('Se connecter')->form([
            'email' => $email,
            'password' => $password,
        ]));
    }

    protected function hasher(): UserPasswordHasherInterface
    {
        return static::getContainer()->get(UserPasswordHasherInterface::class);
    }

    protected function reload(object $entity): object
    {
        $this->em->clear();

        return $this->em->find($entity::class, $entity->getId());
    }
}
