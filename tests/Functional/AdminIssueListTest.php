<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

final class AdminIssueListTest extends AppWebTestCase
{
    private Issue $bordeauxWorks;
    private Issue $pessacParking;
    private Issue $bordeauxParking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createModerator();
        $works = $this->createCategory('Chantiers');
        $parking = $this->createCategory('Stationnement sauvage');

        $this->bordeauxWorks = $this->createIssueIn($works, 'Bordeaux', '2026-01-10');
        $this->pessacParking = $this->createIssueIn($parking, 'Pessac', '2026-03-01');
        $this->bordeauxParking = $this->createIssueIn($parking, 'Bordeaux', '2026-02-05');

        $this->adminLogin('moderateur@velo-cite.org');
    }

    private function createIssueIn($category, string $city, string $date): Issue
    {
        $issue = $this->createIssue($this->em->find($category::class, $category->getId()));
        $this->em->getConnection()->executeStatement('UPDATE issue SET city = ?, created_at = ? WHERE id = ?', [$city, $date, $issue->getId()]);

        return $issue;
    }

    /**
     * @return list<string>
     */
    private function listedReferences(string $query = ''): array
    {
        $crawler = $this->client->request('GET', '/admin/issue'.$query);
        self::assertResponseIsSuccessful();

        return $crawler->filter('table.issues tbody tr td.reference')->each(fn ($td) => $td->text());
    }

    public function testDefaultSortIsMostRecentFirst(): void
    {
        self::assertSame([
            $this->pessacParking->getReference(),
            $this->bordeauxParking->getReference(),
            $this->bordeauxWorks->getReference(),
        ], $this->listedReferences());
    }

    public function testFilterByCity(): void
    {
        self::assertSame([
            $this->bordeauxParking->getReference(),
            $this->bordeauxWorks->getReference(),
        ], $this->listedReferences('?city=Bordeaux'));
    }

    public function testSortByTypeThenDate(): void
    {
        self::assertSame([
            $this->bordeauxWorks->getReference(),
            $this->pessacParking->getReference(),
            $this->bordeauxParking->getReference(),
        ], $this->listedReferences('?sort=category'));
    }

    public function testSortByOldestFirst(): void
    {
        self::assertSame([
            $this->bordeauxWorks->getReference(),
            $this->bordeauxParking->getReference(),
            $this->pessacParking->getReference(),
        ], $this->listedReferences('?sort=date&direction=asc'));
    }

    public function testCityFilterProposesKnownCities(): void
    {
        $crawler = $this->client->request('GET', '/admin/issue');

        self::assertSame(['', 'Bordeaux', 'Pessac'], $crawler->filter('select[name="city"] option')->each(fn ($o) => $o->attr('value')));
    }

    public function testCsvExportAppliesFilters(): void
    {
        $this->client->request('GET', '/admin/issue/export?city=Bordeaux&sort=date&direction=asc');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');
        self::assertStringContainsString('attachment', $this->client->getResponse()->headers->get('content-disposition'));

        $content = $this->client->getInternalResponse()->getContent();
        $lines = array_values(array_filter(explode("\n", trim(preg_replace('/^\xEF\xBB\xBF/', '', $content)))));
        self::assertCount(3, $lines);
        self::assertStringStartsWith('Numéro;', $lines[0]);
        self::assertStringStartsWith($this->bordeauxWorks->getReference().';', $lines[1]);
        self::assertStringStartsWith($this->bordeauxParking->getReference().';', $lines[2]);
        self::assertStringContainsString('Stationnement sauvage', $lines[2]);
    }
}
