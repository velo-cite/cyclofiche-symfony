<?php

namespace App\Tests\Functional;

final class IssueDelaysDisplayTest extends AppWebTestCase
{
    public function testShowPageDisplaysDelays(): void
    {
        $this->createModerator();
        $issue = $this->createIssue(state: 'transmitted');
        $this->em->getConnection()->executeStatement('UPDATE issue SET created_at = ? WHERE id = ?', [(new \DateTimeImmutable('-12 days -1 minute'))->format('Y-m-d H:i:s'), $issue->getId()]);
        $issue = $this->reload($issue);
        $issue->recordStatusChange('pending', 'transmitted', changedAt: new \DateTimeImmutable('-10 days -1 minute'));
        $this->em->flush();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId());

        self::assertSelectorTextContains('.issue-delays', 'Délai de modération');
        self::assertSelectorTextContains('.issue-delays', '2 j');
        self::assertSelectorTextContains('.issue-delays', 'Sans réponse du service compétent depuis');
        self::assertSelectorTextContains('.issue-delays', '10 j');
    }

    public function testDashboardDisplaysStatistics(): void
    {
        $this->createModerator();
        $this->createIssue();
        $this->createIssue();
        $this->createIssue(state: 'transmitted');
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        self::assertSame('2', $crawler->filter('.stat-pending h3')->text());
        self::assertSame('1', $crawler->filter('.stat-waiting-response h3')->text());
    }

    public function testApiExposesWaitingInformation(): void
    {
        $this->createIssue();

        $data = $this->jsonRequest('GET', '/api/issues');

        self::assertSame('moderation', $data['member'][0]['waitingFor']);
        self::assertIsInt($data['member'][0]['waitingDelay']);
    }
}
