<?php

namespace App\Tests\Functional;

use App\Entity\FieldReport;
use App\Entity\Issue;
use App\Entity\IssueVote;
use App\Entity\User;

/**
 * RGPD : un cycliste peut supprimer son compte. Ses fiches restent (utiles à tous) mais sont anonymisées.
 */
final class AccountDeletionTest extends AppWebTestCase
{
    public function testWrongPasswordKeepsTheAccount(): void
    {
        $this->createUser('cycliste@example.com');
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $this->jsonRequest('DELETE', '/api/me', ['password' => 'mauvais'], $token);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->em->getRepository(User::class)->findOneBy(['email' => 'cycliste@example.com']));
    }

    public function testDeletingTheAccountAnonymisesItsIssuesAndRemovesItsTraces(): void
    {
        $user = $this->createUser('cycliste@example.com');
        $withAccount = $this->createIssue();
        $withAccount->setCreator($user);
        $byEmail = $this->createIssue(); // signalée sans compte avec la même adresse
        (new \ReflectionProperty(Issue::class, 'email'))->setValue($byEmail, 'Cycliste@example.com');
        $other = $this->createIssue();
        $this->em->persist(new IssueVote($other, $user));
        $this->em->persist(new FieldReport($other, $user, 'C\'est réparé'));
        $this->em->flush();
        $ids = [$withAccount->getId(), $byEmail->getId(), $other->getId()];
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $this->jsonRequest('DELETE', '/api/me', ['password' => self::PASSWORD], $token);

        self::assertResponseStatusCodeSame(204);
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->findOneBy(['email' => 'cycliste@example.com']));
        foreach ([$ids[0], $ids[1]] as $id) {
            $issue = $this->em->getRepository(Issue::class)->find($id);
            self::assertNotNull($issue, 'la fiche est conservée');
            self::assertNull($issue->getCreator());
            self::assertSame('', $issue->getEmail());
            self::assertSame('Compte supprimé', trim($issue->getFirstname().' '.$issue->getLastname()));
            self::assertNull($issue->getPhone());
        }
        // la fiche d'une autre personne n'est pas touchée, mais le soutien et l'observation disparaissent
        $other = $this->em->getRepository(Issue::class)->find($ids[2]);
        self::assertSame('jeanne@example.com', $other->getEmail());
        self::assertCount(0, $other->getVotes());
        self::assertCount(0, $other->getFieldReports());

        // plus de connexion possible
        $this->jsonRequest('POST', '/api/login_check', ['username' => 'cycliste@example.com', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(401);
    }

    public function testModeratorCanDeleteAnAccountOnRequest(): void
    {
        $user = $this->createUser('cycliste@example.com');
        $issue = $this->createIssue();
        $issue->setCreator($user);
        $this->em->flush();
        $userId = $user->getId();
        $issueId = $issue->getId();
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/user/'.$userId);
        $this->client->submit($crawler->filter('form.delete-account')->form());

        self::assertResponseRedirects('/admin/user');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Compte supprimé');
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->find($userId));
        self::assertSame('', $this->em->getRepository(Issue::class)->find($issueId)->getEmail());
    }
}
