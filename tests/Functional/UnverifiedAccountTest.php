<?php

namespace App\Tests\Functional;

use App\Entity\Issue;

final class UnverifiedAccountTest extends AppWebTestCase
{
    public function testUnverifiedAccountCannotReportAnIssue(): void
    {
        $this->createUser('nouveau@example.com', verified: false);
        $category = $this->createCategory();
        $token = $this->apiLogin('nouveau@example.com')['token'];

        $data = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Bordure dangereuse',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
        ], $token, 'application/ld+json');

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('Confirmez votre adresse email', json_encode($data, JSON_UNESCAPED_UNICODE));
        self::assertSame(0, $this->em->getRepository(Issue::class)->count([]));
    }

    public function testProfileTellsWhetherTheAccountIsVerified(): void
    {
        $this->createUser('nouveau@example.com', verified: false);
        $this->createUser('ancien@example.com');

        $unverified = $this->jsonRequest('GET', '/api/me', token: $this->apiLogin('nouveau@example.com')['token']);
        $verified = $this->jsonRequest('GET', '/api/me', token: $this->apiLogin('ancien@example.com')['token']);

        self::assertFalse($unverified['verified']);
        self::assertTrue($verified['verified']);
    }

    public function testUnverifiedAccountCanAskForANewConfirmationEmail(): void
    {
        $this->createUser('nouveau@example.com', verified: false);
        $token = $this->apiLogin('nouveau@example.com')['token'];

        $this->jsonRequest('POST', '/api/me/verification-email', [], $token);

        self::assertResponseIsSuccessful();
        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'To', 'nouveau@example.com');
    }

    public function testVerifiedAccountDoesNotReceiveAConfirmationEmailAgain(): void
    {
        $this->createUser('ancien@example.com');
        $token = $this->apiLogin('ancien@example.com')['token'];

        $this->jsonRequest('POST', '/api/me/verification-email', [], $token);

        self::assertResponseStatusCodeSame(409);
        self::assertEmailCount(0);
    }
}
