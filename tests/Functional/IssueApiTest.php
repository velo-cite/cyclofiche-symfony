<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

final class IssueApiTest extends AppWebTestCase
{
    public function testCategoriesAreListed(): void
    {
        $this->createCategory('Chantiers');
        $this->createCategory('Stationnement vélo');

        $data = $this->jsonRequest('GET', '/api/issue_categories');

        self::assertResponseIsSuccessful();
        self::assertCount(2, $data['member']);
        self::assertSame(['@id', '@type', 'id', 'heatmap', 'libelle', 'image'], array_keys($data['member'][0]));
    }

    public function testAnonymousCanReportIssueWithContactDetails(): void
    {
        $category = $this->createCategory();

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
            'phone' => '0601020304',
        ], contentType: 'application/ld+json');

        self::assertResponseStatusCodeSame(201);
        // sans compte : en attente de la confirmation de l'email (cf. AnonymousReportConfirmationTest)
        self::assertSame('submitted', $data['state']);
        self::assertSame(md5('jeanne@example.com'), $data['emailCrypted']);

        $issue = $this->em->getRepository(Issue::class)->find($data['id']);
        self::assertNull($issue->getCreator());
        self::assertNotNull($issue->getCreatedAt());

        // Le passage en attente de traitement est horodaté, une fois l'email confirmé
        $this->confirmReportByEmail();
        $this->em->clear();
        $issue = $this->em->getRepository(Issue::class)->find($data['id']);
        self::assertCount(1, $issue->getStatusChanges());
        self::assertSame('pending', $issue->getStatusChanges()->first()->getToState());
        self::assertNull($issue->getStatusChanges()->first()->getAuthorName());
        self::assertSame('En attente de traitement', $issue->getStateLabel());
    }

    public function testPhoneIsOptional(): void
    {
        $category = $this->createCategory();

        $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');

        self::assertResponseStatusCodeSame(201);
    }

    public function testAnonymousIssueWithoutContactDetailsIsRejected(): void
    {
        $category = $this->createCategory();

        $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
        ], contentType: 'application/ld+json');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(Issue::class)->count([]));
    }

    public function testLoggedUserIssueIsLinkedToTheirAccount(): void
    {
        $user = $this->createUser('cycliste@example.com');
        $category = $this->createCategory();
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Bordure dangereuse',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
        ], $token, 'application/ld+json');

        self::assertResponseStatusCodeSame(201);
        $issue = $this->em->getRepository(Issue::class)->find($data['id']);
        self::assertSame($user->getId(), $issue->getCreator()?->getId());
    }

    public function testIssueListDoesNotExposePersonalData(): void
    {
        $this->createIssue();

        $data = $this->jsonRequest('GET', '/api/issues');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $data['member']);
        self::assertArrayNotHasKey('email', $data['member'][0]);
        self::assertArrayNotHasKey('phone', $data['member'][0]);
    }

    public function testIssueDetailDoesNotExposePersonalData(): void
    {
        $issue = $this->createIssue();

        $data = $this->jsonRequest('GET', '/api/issues/'.$issue->getId());

        // Le détail n'est pas exposé par l'API ; s'il l'est un jour, il ne doit pas contenir de données personnelles
        if (404 === $this->client->getResponse()->getStatusCode()) {
            $this->addToAssertionCount(1);

            return;
        }
        self::assertResponseIsSuccessful();
        self::assertArrayNotHasKey('email', $data);
        self::assertArrayNotHasKey('phone', $data);
    }

    public function testAnonymousCannotModifyIssue(): void
    {
        $issue = $this->createIssue();

        $this->jsonRequest('PATCH', '/api/issues/'.$issue->getId(), ['state' => 'done'], contentType: 'application/merge-patch+json');
        self::assertContains($this->client->getResponse()->getStatusCode(), [401, 403, 405]);

        $this->jsonRequest('PUT', '/api/issues/'.$issue->getId(), ['state' => 'done'], contentType: 'application/ld+json');
        self::assertContains($this->client->getResponse()->getStatusCode(), [401, 403, 405]);

        self::assertSame('pending', $this->reload($issue)->getState());
    }

    public function testUserCannotModifyIssue(): void
    {
        $issue = $this->createIssue();
        $this->createUser('cycliste@example.com');
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $this->jsonRequest('PATCH', '/api/issues/'.$issue->getId(), ['state' => 'done'], $token, 'application/merge-patch+json');
        self::assertContains($this->client->getResponse()->getStatusCode(), [401, 403, 405]);

        self::assertSame('pending', $this->reload($issue)->getState());
    }
}
