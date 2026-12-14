<?php

namespace App\Tests\Functional;

final class DuplicateDetectionTest extends AppWebTestCase
{
    public function testOpenIssuesNearbyAreSuggestedBeforeSubmitting(): void
    {
        $category = $this->createCategory('Chantiers');
        $open = $this->createIssue($category, 'transmitted'); // 44.8378,-0.5792
        $this->createIssue($category, 'resolved');

        $data = $this->jsonRequest('GET', '/api/issues/nearby?location=44.8380,-0.5790');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $data);
        self::assertSame($open->getId(), $data[0]['id']);
        self::assertSame($open->getReference(), $data[0]['reference']);
        self::assertSame('Chantiers', $data[0]['category']);
        self::assertSame('En cours de traitement / fiche transmise au service compétent', $data[0]['stateLabel']);
        self::assertLessThan(50, $data[0]['distance']);
        self::assertArrayNotHasKey('email', $data[0]);
    }

    public function testFarIssuesAreNotSuggested(): void
    {
        $this->createIssue();

        $data = $this->jsonRequest('GET', '/api/issues/nearby?location=44.8500,-0.6000');

        self::assertSame([], $data);
    }

    public function testInvalidLocationIsRejected(): void
    {
        $this->jsonRequest('GET', '/api/issues/nearby?location=abc');

        self::assertResponseStatusCodeSame(400);
    }
}
