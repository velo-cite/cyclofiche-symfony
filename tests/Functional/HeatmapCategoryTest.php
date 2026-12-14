<?php

namespace App\Tests\Functional;

use App\Entity\IssueCategory;

final class HeatmapCategoryTest extends AppWebTestCase
{
    private function parkingCategory(): IssueCategory
    {
        $category = $this->createCategory('Stationnement auto gênant');
        $category->displayAsHeatmap(true);
        $this->em->flush();

        return $category;
    }

    public function testHeatmapIssuesAreHiddenFromTheBaseMap(): void
    {
        $visible = $this->createIssue($this->createCategory('Chantiers'));
        $this->createIssue($this->parkingCategory());

        $data = $this->jsonRequest('GET', '/api/issues');

        self::assertSame([$visible->getId()], array_column($data['member'], 'id'));
    }

    public function testHeatmapReturnsOnlyAnonymousPoints(): void
    {
        $this->createIssue($this->createCategory('Chantiers'));
        $this->createIssue($this->parkingCategory());

        $data = $this->jsonRequest('GET', '/api/issues/heatmap');

        self::assertResponseIsSuccessful();
        self::assertSame([[44.8378, -0.5792]], $data['points']);
    }

    public function testHeatmapIssuesAreNotDuplicateCandidates(): void
    {
        $this->createIssue($this->parkingCategory());

        self::assertSame([], $this->jsonRequest('GET', '/api/issues/nearby?location=44.8378,-0.5792'));
    }

    public function testCategoryFlagIsExposedAndEditableInAdmin(): void
    {
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/category/new');
        $this->client->submit($crawler->selectButton('Créer la catégorie')->form([
            'issue_category_created[libelle]' => 'Stationnement auto gênant',
            'issue_category_created[heatmap]' => true,
        ]));

        $data = $this->jsonRequest('GET', '/api/issue_categories');
        self::assertTrue($data['member'][0]['heatmap']);
    }

    public function testReporterStillSeesTheirHeatmapIssues(): void
    {
        $this->createUser('jeanne@example.com');
        $this->createIssue($this->parkingCategory());
        $token = $this->apiLogin('jeanne@example.com')['token'];

        $data = $this->jsonRequest('GET', '/api/me/issues', token: $token);

        self::assertCount(1, $data['member']);
    }
}
