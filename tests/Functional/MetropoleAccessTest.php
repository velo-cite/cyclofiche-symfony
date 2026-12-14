<?php

namespace App\Tests\Functional;

final class MetropoleAccessTest extends AppWebTestCase
{
    public function testMetropoleOnlyListsTransmittedIssues(): void
    {
        $pending = $this->createIssue(state: 'pending');
        $refused = $this->createIssue(state: 'refused');
        $transmitted = $this->createIssue(state: 'transmitted');
        $scheduled = $this->createIssue(state: 'scheduled');
        $this->createOrganisationUser();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $crawler = $this->client->request('GET', '/admin/issue');

        $references = $crawler->filter('table.issues td.reference')->each(fn ($td) => trim($td->text()));
        sort($references);
        $expected = [$transmitted->getReference(), $scheduled->getReference()];
        sort($expected);
        self::assertSame($expected, $references);
        self::assertNotContains($pending->getReference(), $references);
        self::assertNotContains($refused->getReference(), $references);

        $this->client->request('GET', '/admin/issue/export');
        $csv = $this->client->getResponse()->getContent();
        self::assertStringNotContainsString($pending->getReference(), $csv);
        self::assertStringContainsString($transmitted->getReference(), $csv);
    }

    public function testMetropoleCannotOpenAnIssueNotYetTransmitted(): void
    {
        $pending = $this->createIssue(state: 'pending');
        $this->createOrganisationUser();
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('GET', '/admin/issue/'.$pending->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testModeratorSeesEverything(): void
    {
        $pending = $this->createIssue(state: 'pending');
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('GET', '/admin/issue/'.$pending->getId());
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/issue');
        self::assertSelectorTextContains('table.issues', $pending->getReference());
    }
}
