<?php

namespace App\Tests\Functional;

use App\Entity\User;

final class RegistrationTest extends AppWebTestCase
{
    private function payload(array $override = []): array
    {
        return array_merge([
            'email' => 'nouveau@example.com',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'phone' => '0601020304',
            'password' => self::PASSWORD,
        ], $override);
    }

    public function testRegisterCreatesUnverifiedUserAndSendsConfirmationEmail(): void
    {
        $data = $this->jsonRequest('POST', '/api/register', $this->payload());

        self::assertResponseStatusCodeSame(201);
        self::assertArrayHasKey('message', $data);
        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'To', 'nouveau@example.com');

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'nouveau@example.com']);
        self::assertNotNull($user);
        self::assertFalse($user->isVerified());
        self::assertNotSame(self::PASSWORD, $user->getPassword(), 'Le mot de passe doit être hashé');
    }

    public function testRegisterWithAlreadyUsedEmailReturnsConflict(): void
    {
        $this->createUser('nouveau@example.com');

        $data = $this->jsonRequest('POST', '/api/register', $this->payload());

        self::assertResponseStatusCodeSame(409);
        self::assertArrayHasKey('error', $data);
        self::assertEmailCount(0);
    }

    /**
     * @dataProvider invalidPayloads
     */
    public function testRegisterRejectsInvalidPayload(array $override): void
    {
        $this->jsonRequest('POST', '/api/register', $this->payload($override));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(User::class)->count([]));
    }

    public static function invalidPayloads(): iterable
    {
        yield 'email invalide' => [['email' => 'pas-un-email']];
        yield 'prénom vide' => [['firstname' => '']];
        yield 'téléphone vide' => [['phone' => '']];
        yield 'mot de passe faible' => [['password' => 'azerty']];
    }

    public function testVerifyEmailActivatesAccountAndReturnsTokens(): void
    {
        $this->jsonRequest('POST', '/api/register', $this->payload());
        $link = $this->extractLink(self::getMailerMessage()->getHtmlBody());

        // Le lien de l'email pointe vers l'application front, qui appelle ensuite l'API avec la même query string
        self::assertStringContainsString('/verify/email?', $link);
        $query = parse_url($link, PHP_URL_QUERY);

        $data = $this->jsonRequest('GET', '/api/verify/email?'.$query);

        self::assertResponseIsSuccessful();
        self::assertNotEmpty($data['token']);
        self::assertNotEmpty($data['refresh_token']);

        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'nouveau@example.com']);
        self::assertTrue($user->isVerified());
    }

    public function testVerifyEmailWithTamperedSignatureFails(): void
    {
        $this->jsonRequest('POST', '/api/register', $this->payload());
        $query = parse_url($this->extractLink(self::getMailerMessage()->getHtmlBody()), PHP_URL_QUERY);
        $query = preg_replace('/signature=[^&]+/', 'signature=invalide', $query);

        $this->jsonRequest('GET', '/api/verify/email?'.$query);

        self::assertResponseStatusCodeSame(400);
    }

    public function testVerifyEmailWithoutIdFails(): void
    {
        $this->jsonRequest('GET', '/api/verify/email');
        self::assertResponseStatusCodeSame(400);
    }

    public function testVerifyEmailWithUnknownUserFails(): void
    {
        $this->jsonRequest('GET', '/api/verify/email?id=999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testVerifyEmailPageIsServed(): void
    {
        $this->client->request('GET', '/verify/email');
        self::assertResponseIsSuccessful();
    }

    private function extractLink(string $html): string
    {
        self::assertSame(1, preg_match('/href="([^"]+)"/', $html, $matches));

        return html_entity_decode($matches[1]);
    }
}
