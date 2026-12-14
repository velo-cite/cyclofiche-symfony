<?php

namespace App\Tests\Functional;

final class AdminDashboardTest extends AppWebTestCase
{
    public function testModeratorSeesTheOldestIssuesToModerateFirst(): void
    {
        $this->createModerator();
        $older = $this->createIssue();
        $newer = $this->createIssue();
        (new \ReflectionProperty($older, 'createdAt'))->setValue($older, new \DateTimeImmutable('-3 days'));
        $transmitted = $this->createIssue(state: 'transmitted');
        $this->em->flush();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        $links = $crawler->filter('.dashboard-queue tbody a')->each(fn ($a) => $a->attr('href'));
        self::assertSame(['/admin/issue/'.$older->getId(), '/admin/issue/'.$newer->getId()], $links);
        self::assertSelectorNotExists('.dashboard-queue a[href="/admin/issue/'.$transmitted->getId().'"]');
    }

    public function testMetropoleQueueListsTransmittedIssues(): void
    {
        $this->createOrganisationUser();
        $pending = $this->createIssue();
        $transmitted = $this->createIssue(state: 'transmitted');
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $crawler = $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        self::assertSame(['/admin/issue/'.$transmitted->getId()], $crawler->filter('.dashboard-queue tbody a')->each(fn ($a) => $a->attr('href')));
        self::assertSelectorNotExists('.dashboard-queue a[href="/admin/issue/'.$pending->getId().'"]');
    }
}
