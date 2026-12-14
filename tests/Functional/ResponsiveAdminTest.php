<?php

namespace App\Tests\Functional;

final class ResponsiveAdminTest extends AppWebTestCase
{
    public function testAdminTablesScrollHorizontallyOnSmallScreens(): void
    {
        $issue = $this->createIssue();
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue');
        self::assertSame(0, $crawler->filter('table')->reduce(fn ($table) => !$table->closest('.table-responsive'))->count());

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue->getId());
        self::assertSame(0, $crawler->filter('table')->reduce(fn ($table) => !$table->closest('.table-responsive'))->count());
        self::assertSelectorExists('meta[name="viewport"]');
    }
}
