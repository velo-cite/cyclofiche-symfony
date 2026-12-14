<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

final class IssueModerationControlTest extends AppWebTestCase
{
    public function testReporterCanGiveATitle(): void
    {
        $category = $this->createCategory();

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'title' => 'Piste coupée par un chantier',
            'description' => 'Barrières sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Piste coupée par un chantier', $data['title']);
    }

    public function testModeratorControlsTitleAndCategory(): void
    {
        $this->createModerator();
        $issue = $this->createIssue($this->createCategory('Chantiers'));
        $parking = $this->createCategory('Stationnement sauvage');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId().'/edit');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'issue_control[title]' => 'Voiture sur la piste',
            'issue_control[category]' => $parking->getId(),
        ]));

        self::assertResponseRedirects('/admin/issue/'.$issue->getId());
        /** @var Issue $issue */
        $issue = $this->reload($issue);
        self::assertSame('Voiture sur la piste', $issue->getTitle());
        self::assertSame('Stationnement sauvage', $issue->getCategory()->getLibelle());
    }

    public function testArchivedCategoriesAreNotProposed(): void
    {
        $this->createModerator();
        $issue = $this->createIssue($this->createCategory('Chantiers'));
        $archived = $this->createCategory('Ancienne');
        $archived->archive();
        $this->em->flush();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId().'/edit');

        self::assertCount(0, $crawler->filter('option:contains("Ancienne")'));
    }

    public function testOrganisationUserCannotEditIssue(): void
    {
        $this->createOrganisationUser();
        $issue = $this->createIssue();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('GET', '/admin/issue/'.$issue->getId().'/edit');

        self::assertResponseStatusCodeSame(403);
    }

    public function testShowPageListsOtherIssuesNearby(): void
    {
        $this->createModerator();
        $category = $this->createCategory();
        $issue = $this->createIssueAt($category, '44.8378,-0.5792');
        $nearby = $this->createIssueAt($category, '44.8380,-0.5795'); // ~30 m
        $far = $this->createIssueAt($category, '44.8800,-0.5200'); // ~6 km
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId());

        $list = $crawler->filter('.issue-nearby');
        self::assertStringContainsString($nearby->getReference(), $list->text());
        self::assertStringNotContainsString($far->getReference(), $list->text());
        self::assertStringNotContainsString($issue->getReference(), $list->text());
    }

    private function createIssueAt($category, string $location): Issue
    {
        $issue = $this->createIssue($this->em->find($category::class, $category->getId()));
        $this->em->getConnection()->executeStatement('UPDATE issue SET location = ? WHERE id = ?', [$location, $issue->getId()]);
        $this->em->clear();

        return $this->em->find(Issue::class, $issue->getId());
    }
}
