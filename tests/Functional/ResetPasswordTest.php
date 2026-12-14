<?php

namespace App\Tests\Functional;

use App\Entity\ResetPasswordRequest;

final class ResetPasswordTest extends AppWebTestCase
{
    private const NEW_PASSWORD = 'Nouveau-Mot2Passe#Gironde';

    public function testApiRequestRequiresEmail(): void
    {
        $data = $this->jsonRequest('POST', '/api/reset-password/request', ['email' => '']);

        self::assertResponseStatusCodeSame(400);
        self::assertArrayHasKey('error', $data);
    }

    public function testApiRequestWithUnknownEmailDoesNotRevealIt(): void
    {
        $data = $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'inconnu@example.com']);

        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('message', $data);
        self::assertEmailCount(0);
    }

    public function testApiRequestSendsResetEmailWithSameMessage(): void
    {
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'inconnu@example.com']);
        $unknownMessage = json_decode($this->client->getResponse()->getContent(), true)['message'];

        $this->createUser('cycliste@example.com');
        $data = $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);

        self::assertResponseIsSuccessful();
        self::assertSame($unknownMessage, $data['message'], 'La réponse ne doit pas révéler si le compte existe');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'cycliste@example.com');
        self::assertEmailHtmlBodyContains($email, '/app/reset-password/reset/');
    }

    public function testSecondRequestIsThrottled(): void
    {
        $this->createUser('cycliste@example.com');

        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->em->getRepository(ResetPasswordRequest::class)->count([]));
    }

    public function testUserCanResetPasswordWithEmailLink(): void
    {
        $this->createUser('cycliste@example.com');
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);
        $link = $this->extractResetLink();

        // Le token est retiré de l'URL et stocké en session
        $this->client->request('GET', $link);
        self::assertResponseRedirects('/app/reset-password/reset');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => self::NEW_PASSWORD,
        ]));

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('body[data-flashes*="success"]');

        // Ancien mot de passe refusé, nouveau accepté
        $this->jsonRequest('POST', '/api/login_check', ['username' => 'cycliste@example.com', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(401);
        $this->apiLogin('cycliste@example.com', self::NEW_PASSWORD);

        self::assertSame(0, $this->em->getRepository(ResetPasswordRequest::class)->count([]));
    }

    public function testResetLinkCanOnlyBeUsedOnce(): void
    {
        $this->createUser('cycliste@example.com');
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);
        $link = $this->extractResetLink();

        $this->client->request('GET', $link);
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => self::NEW_PASSWORD,
        ]));

        $this->client->request('GET', $link);
        $this->client->followRedirect();

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('body[data-flashes*="error"]');
    }

    public function testResetFormRejectsMismatchedPasswords(): void
    {
        $user = $this->createUser('cycliste@example.com');
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);

        $this->client->request('GET', $this->extractResetLink());
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => 'autre-chose',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertSame($user->getPassword(), $this->reload($user)->getPassword());
    }

    public function testResetFormRejectsWeakPassword(): void
    {
        $this->createUser('cycliste@example.com');
        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'cycliste@example.com']);

        $this->client->request('GET', $this->extractResetLink());
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'change_password_form[plainPassword][first]' => 'azerty',
            'change_password_form[plainPassword][second]' => 'azerty',
        ]));

        self::assertResponseStatusCodeSame(422);
    }

    public function testInvalidTokenRedirectsHomeWithError(): void
    {
        $this->client->request('GET', '/app/reset-password/reset/token-invalide');
        $this->client->followRedirect();

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('body[data-flashes*="error"]');
    }

    public function testResetPageWithoutTokenIsNotFound(): void
    {
        $this->client->request('GET', '/app/reset-password/reset');

        self::assertResponseStatusCodeSame(404);
    }

    public function testModeratorCanResetPasswordFromHtmlFormAndLoginOnAdmin(): void
    {
        $this->createModerator('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton("Envoyer l'email de réinitialisation")->form([
            'reset_password_request_form[email]' => 'moderateur@velo-cite.org',
        ]));
        self::assertResponseRedirects('/reset-password/check-email');
        self::assertEmailCount(1);
        $link = $this->extractResetLink();

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->client->request('GET', $link);
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Enregistrer')->form([
            'change_password_form[plainPassword][first]' => self::NEW_PASSWORD,
            'change_password_form[plainPassword][second]' => self::NEW_PASSWORD,
        ]));

        self::assertResponseRedirects('/admin/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'mot de passe a bien été modifié');

        $this->adminLogin('moderateur@velo-cite.org', self::NEW_PASSWORD);
        self::assertResponseRedirects('/admin/');
    }

    public function testHtmlFormWithUnknownEmailShowsSamePage(): void
    {
        $crawler = $this->client->request('GET', '/reset-password');
        $this->client->submit($crawler->selectButton("Envoyer l'email de réinitialisation")->form([
            'reset_password_request_form[email]' => 'inconnu@example.com',
        ]));

        self::assertResponseRedirects('/reset-password/check-email');
        self::assertEmailCount(0);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testOrganisationUserCanRequestReset(): void
    {
        $this->createOrganisationUser('agent@bordeaux-metropole.fr');

        $this->jsonRequest('POST', '/api/reset-password/request', ['email' => 'agent@bordeaux-metropole.fr']);

        self::assertEmailCount(1);
        self::assertSame(1, $this->em->getRepository(ResetPasswordRequest::class)->count([]));
    }

    private function extractResetLink(): string
    {
        $html = self::getMailerMessage()->getHtmlBody();
        self::assertSame(1, preg_match('#href="([^"]*/app/reset-password/reset/[^"]+)"#', $html, $matches));

        return html_entity_decode($matches[1]);
    }
}
