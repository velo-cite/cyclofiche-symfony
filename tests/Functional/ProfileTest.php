<?php

namespace App\Tests\Functional;

use App\Entity\User;

final class ProfileTest extends AppWebTestCase
{
    private function token(): string
    {
        $this->createUser('cycliste@example.com');

        return $this->apiLogin('cycliste@example.com')['token'];
    }

    public function testUserReadsTheirProfile(): void
    {
        $data = $this->jsonRequest('GET', '/api/me', token: $this->token());

        self::assertResponseIsSuccessful();
        self::assertSame('cycliste@example.com', $data['email']);
        self::assertArrayHasKey('firstname', $data);
        self::assertArrayHasKey('lastname', $data);
        self::assertArrayHasKey('phone', $data);
        self::assertArrayNotHasKey('password', $data);
    }

    public function testUserUpdatesTheirPersonalInformation(): void
    {
        $token = $this->token();

        $data = $this->jsonRequest('PATCH', '/api/me', ['firstname' => 'Camille', 'lastname' => 'Roue', 'phone' => '0700000000'], $token);

        self::assertResponseIsSuccessful();
        self::assertSame('Camille', $data['firstname']);
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'cycliste@example.com']);
        $this->em->refresh($user);
        self::assertSame('Roue', $user->getLastname());
        self::assertSame('0700000000', $user->getPhone());
    }

    public function testPersonalInformationIsValidated(): void
    {
        $data = $this->jsonRequest('PATCH', '/api/me', ['firstname' => '', 'lastname' => 'Roue', 'phone' => str_repeat('0', 20)], $this->token());

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('firstname', $data['errors']);
        self::assertArrayHasKey('phone', $data['errors']);
    }

    public function testUserChangesTheirPassword(): void
    {
        $token = $this->token();

        $this->jsonRequest('POST', '/api/me/password', ['currentPassword' => self::PASSWORD, 'newPassword' => 'Nouveau-Mot-De-Passe!2027'], $token);

        self::assertResponseIsSuccessful();
        $this->jsonRequest('POST', '/api/login_check', ['username' => 'cycliste@example.com', 'password' => 'Nouveau-Mot-De-Passe!2027']);
        self::assertResponseIsSuccessful();
        $this->jsonRequest('POST', '/api/login_check', ['username' => 'cycliste@example.com', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(401);
    }

    public function testWrongCurrentPasswordIsRejected(): void
    {
        $data = $this->jsonRequest('POST', '/api/me/password', ['currentPassword' => 'faux', 'newPassword' => 'Nouveau-Mot-De-Passe!2027'], $this->token());

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('currentPassword', $data['errors']);
    }

    public function testWeakNewPasswordIsRejected(): void
    {
        $data = $this->jsonRequest('POST', '/api/me/password', ['currentPassword' => self::PASSWORD, 'newPassword' => 'abc'], $this->token());

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('newPassword', $data['errors']);
    }

    public function testAnonymousCannotAccessProfile(): void
    {
        $this->jsonRequest('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
        $this->jsonRequest('POST', '/api/me/password', ['currentPassword' => 'x', 'newPassword' => 'y']);
        self::assertResponseStatusCodeSame(401);
    }
}
