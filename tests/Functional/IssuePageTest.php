<?php

namespace App\Tests\Functional;

use App\Entity\Photo;

final class IssuePageTest extends AppWebTestCase
{
    public function testIssuePageShowsAllPublicInformation(): void
    {
        $issue = $this->createIssue(state: 'transmitted');
        $issue->control('Piste coupée', $issue->getCategory());
        $issue->recordStatusChange('pending', 'transmitted', 'Transmis au pôle territorial', 'Paul Modo');
        $this->em->persist(new Photo($issue, 'abc.png'));
        $this->em->flush();

        $crawler = $this->client->request('GET', '/cyclofiche/'.$issue->getReference());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Piste coupée');
        self::assertSelectorTextContains('.issue-reference', $issue->getReference());
        self::assertSelectorTextContains('.issue-category', 'Chantiers');
        self::assertSelectorTextContains('.issue-state', 'En cours de traitement');
        self::assertSelectorTextContains('.issue-address', '1 cours Victor Hugo');
        self::assertSelectorTextContains('.issue-description', 'Trou dans la piste cyclable');
        self::assertSelectorExists('.issue-photos img[src="/uploads/photos/abc.png"]');
        self::assertSelectorTextContains('.issue-history', 'Transmis au pôle territorial');
        self::assertSelectorExists('[data-issue-actions][data-issue-id="'.$issue->getId().'"]');

        $html = $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('jeanne@example.com', $html);
        self::assertStringNotContainsString('0601020304', $html);
        self::assertStringNotContainsString('Paul Modo', $html);
    }

    public function testUnknownReferenceIsNotFound(): void
    {
        $this->client->request('GET', '/cyclofiche/F-2000-01-01');

        self::assertResponseStatusCodeSame(404);
    }

    public function testHeatmapIssuesHaveNoPublicPage(): void
    {
        $category = $this->createCategory('Stationnement sauvage');
        $category->displayAsHeatmap(true);
        $issue = $this->createIssue($category);

        $this->client->request('GET', '/cyclofiche/'.$issue->getReference());

        self::assertResponseStatusCodeSame(404);
    }

    public function testApiExposesThePageUrl(): void
    {
        $issue = $this->createIssue();

        $data = $this->jsonRequest('GET', '/api/issues');

        self::assertSame('/cyclofiche/'.$issue->getReference(), $data['member'][0]['url']);
    }
}
