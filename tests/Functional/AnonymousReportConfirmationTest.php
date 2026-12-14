<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

/**
 * Signalement sans compte : la fiche n'est prise en compte qu'après confirmation de l'adresse email.
 */
final class AnonymousReportConfirmationTest extends AppWebTestCase
{
    private function reportWithoutAccount(): array
    {
        $category = $this->createCategory();

        return $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Voiture garée sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');
    }

    private function confirmationLink(): string
    {
        preg_match('#href="([^"]*/signalement/confirmer/[^"]+)"#', (string) self::getMailerMessage()->getHtmlBody(), $match);
        self::assertNotEmpty($match, 'lien de confirmation absent du mail');

        return html_entity_decode($match[1]);
    }

    public function testReportWithoutAccountWaitsForEmailConfirmation(): void
    {
        $this->createModerator();

        $data = $this->reportWithoutAccount();

        self::assertResponseStatusCodeSame(201);
        self::assertSame('submitted', $data['state']);
        self::assertSame('À confirmer par email', $data['stateLabel']);
        // seul le mail de confirmation part : ni les modérateurs ni le suivi de statut
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'jeanne@example.com');
        self::assertStringContainsString('Confirmez votre signalement', (string) $email->getSubject());
    }

    public function testUnconfirmedReportIsNotPublic(): void
    {
        $data = $this->reportWithoutAccount();

        $list = $this->jsonRequest('GET', '/api/issues');
        self::assertSame([], array_column($list['member'] ?? $list, 'id'));

        $this->client->request('GET', '/api/issues/'.$data['id']);
        self::assertResponseStatusCodeSame(404);

        $nearby = $this->jsonRequest('GET', '/api/issues/nearby?location=44.8378,-0.5792');
        self::assertCount(0, $nearby['member'] ?? $nearby);
    }

    public function testConfirmationLinkSubmitsTheReport(): void
    {
        $this->createModerator();
        $data = $this->reportWithoutAccount();
        $link = $this->confirmationLink();

        $this->client->request('GET', $link);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Signalement confirmé');
        $this->em->clear();
        $issue = $this->em->getRepository(Issue::class)->find($data['id']);
        self::assertSame('pending', $issue->getState());
        // les notifications habituelles partent maintenant (cycliste + modérateurs)
        self::assertGreaterThanOrEqual(3, count(self::getMailerMessages()));

        // un second clic ne refait rien
        $this->client->request('GET', $link);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Signalement déjà confirmé');
    }

    public function testUnknownConfirmationLinkIsRejected(): void
    {
        $this->client->request('GET', '/signalement/confirmer/inconnu');

        self::assertResponseStatusCodeSame(404);
    }

    public function testReportWithAVerifiedAccountIsSubmittedImmediately(): void
    {
        $this->createUser('cycliste@example.com');
        $category = $this->createCategory();
        $token = $this->apiLogin('cycliste@example.com')['token'];

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Bordure dangereuse',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
        ], $token, 'application/ld+json');

        self::assertSame('pending', $data['state']);
    }
}
