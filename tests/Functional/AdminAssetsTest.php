<?php

namespace App\Tests\Functional;

/**
 * Le back-office n'utilise qu'un thème : AdminLTE 3.2 (Bootstrap 4) + Font Awesome.
 */
final class AdminAssetsTest extends AppWebTestCase
{
    public function testAdminLoadsASingleTheme(): void
    {
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');
        $this->client->request('GET', '/admin/');

        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame(1, substr_count($html, 'adminlte.min.css'), 'AdminLTE 3 uniquement, pas la 4 de l\'importmap');
        self::assertStringNotContainsString('bootstrap', $html, 'pas de Bootstrap 5 en plus de celui d\'AdminLTE');
        self::assertStringContainsString('fontawesome', $html);
    }

    public function testLoginPageLoadsTheSameTheme(): void
    {
        $this->client->request('GET', '/admin/login');

        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame(1, substr_count($html, 'adminlte.min.css'));
        self::assertStringNotContainsString('bootstrap', $html);
    }
}
