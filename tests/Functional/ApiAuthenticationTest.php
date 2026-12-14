<?php

namespace App\Tests\Functional;

final class ApiAuthenticationTest extends AppWebTestCase
{
    public function testLoginReturnsJwtAndRefreshToken(): void
    {
        $this->createUser('cycliste@example.com');

        $data = $this->apiLogin('cycliste@example.com');

        self::assertNotEmpty($data['token']);
        self::assertNotEmpty($data['refresh_token']);
    }

    public function testLoginWithWrongPasswordIsRejected(): void
    {
        $this->createUser('cycliste@example.com');

        $this->jsonRequest('POST', '/api/login_check', ['username' => 'cycliste@example.com', 'password' => 'mauvais']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginWithUnknownEmailIsRejected(): void
    {
        $this->jsonRequest('POST', '/api/login_check', ['username' => 'inconnu@example.com', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testModeratorCannotLoginOnApi(): void
    {
        $this->createModerator('moderateur@velo-cite.org');

        $this->jsonRequest('POST', '/api/login_check', ['username' => 'moderateur@velo-cite.org', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testRefreshTokenDeliversNewJwt(): void
    {
        $this->createUser('cycliste@example.com');
        $tokens = $this->apiLogin('cycliste@example.com');

        $data = $this->jsonRequest('POST', '/api/token/refresh', ['refresh_token' => $tokens['refresh_token']]);

        self::assertResponseIsSuccessful();
        self::assertNotEmpty($data['token']);
    }

    public function testInvalidRefreshTokenIsRejected(): void
    {
        $this->jsonRequest('POST', '/api/token/refresh', ['refresh_token' => 'invalide']);

        self::assertResponseStatusCodeSame(401);
    }
}
