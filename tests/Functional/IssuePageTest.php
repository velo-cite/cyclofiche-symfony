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
        self::assertSelectorTextContains('.issue-date', 'signalée le');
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

    public function testReferenceIsNotDisplayed(): void
    {
        $issue = $this->createIssue();
        $this->em->persist(new Photo($issue, 'abc.png'));
        $this->em->flush();

        $crawler = $this->client->request('GET', '/cyclofiche/'.$issue->getReference());

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.issue-reference');
        self::assertStringNotContainsString($issue->getReference(), $crawler->filter('title')->text());
        self::assertStringNotContainsString($issue->getReference(), $crawler->filter('body')->text());
        self::assertStringNotContainsString($issue->getReference(), (string) $crawler->filter('img[alt^="Photo"]')->attr('alt'));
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

    public function testSeveralPhotosAreShownInACarousel(): void
    {
        $issue = $this->createIssue();
        foreach (['a.png', 'b.png', 'c.png'] as $file) {
            $this->em->persist(new Photo($issue, $file));
        }
        $this->em->flush();

        $this->client->request('GET', '/cyclofiche/'.$issue->getReference());

        self::assertSelectorCount(3, '.issue-photos [data-carousel] [data-carousel-slide]');
        self::assertSelectorExists('.issue-photos [data-carousel-prev]');
        self::assertSelectorExists('.issue-photos [data-carousel-next]');
        self::assertSelectorCount(3, '.issue-photos [data-carousel-dot]');

        $this->em->clear();
        $data = $this->jsonRequest('GET', '/api/issues');
        self::assertSame(['a.png', 'b.png', 'c.png'], array_map(fn ($p) => basename($p['url']), $data['member'][0]['photos']), 'photos dans l\'ordre d\'envoi');
    }

    public function testSinglePhotoHasNoCarouselNavigation(): void
    {
        $issue = $this->createIssue();
        $this->em->persist(new Photo($issue, 'a.png'));
        $this->em->flush();

        $this->client->request('GET', '/cyclofiche/'.$issue->getReference());

        self::assertSelectorCount(1, '.issue-photos [data-carousel-slide]');
        self::assertSelectorNotExists('.issue-photos [data-carousel-next]');
    }
}
