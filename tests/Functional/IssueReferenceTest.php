<?php

namespace App\Tests\Functional;

final class IssueReferenceTest extends AppWebTestCase
{
    private function report(int $categoryId): array
    {
        return $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$categoryId,
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
            'phone' => '0601020304',
        ], contentType: 'application/ld+json');
    }

    public function testIssuesAreNumberedPerMonth(): void
    {
        $category = $this->createCategory();
        $prefix = 'F-'.date('Y').'-'.date('m').'-';

        $first = $this->report($category->getId());
        $second = $this->report($category->getId());

        self::assertSame($prefix.'01', $first['reference']);
        self::assertSame($prefix.'02', $second['reference']);
    }

    public function testNumberingRestartsEachMonth(): void
    {
        $category = $this->createCategory();
        $old = $this->createIssue($category);
        $this->em->getConnection()->executeStatement(
            "UPDATE issue SET reference = 'F-2020-01-07', created_at = '2020-01-15' WHERE id = ?", [$old->getId()]
        );

        $data = $this->report($category->getId());

        self::assertSame('F-'.date('Y').'-'.date('m').'-01', $data['reference']);
    }

    public function testReferenceIsDisplayedInAdmin(): void
    {
        $this->createModerator();
        $issue = $this->createIssue();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('GET', '/admin/issue');
        self::assertSelectorTextContains('table', $issue->getReference());

        $this->client->request('GET', '/admin/issue/'.$issue->getId());
        self::assertSelectorTextContains('h1.issue-title', $issue->getReference());
    }
}
