<?php

namespace App\Tests\Functional;

final class HeatmapPageTest extends AppWebTestCase
{
    public function testParkingHeatmapHasItsOwnPage(): void
    {
        $category = $this->createCategory('Stationnement sauvage');
        $category->displayAsHeatmap(true);
        $this->createIssue($category);
        $this->createIssue($category);

        $this->client->request('GET', '/stationnement-genant');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Stationnement gênant');
        self::assertSelectorExists('#heatmap-map');
        self::assertSelectorTextContains('.heatmap-count', '2');
        self::assertSelectorExists('a[href="/"]');
    }
}
