<?php

namespace App\Tests\Functional;

final class PwaTest extends AppWebTestCase
{
    public function testManifestMakesTheSiteInstallable(): void
    {
        $this->client->request('GET', '/manifest.json');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/manifest+json');
        $manifest = json_decode($this->client->getResponse()->getContent(), true);
        self::assertSame('Cyclofiche', $manifest['short_name']);
        self::assertSame('standalone', $manifest['display']);
        self::assertSame('/', $manifest['start_url']);
        $sizes = array_column($manifest['icons'], 'sizes');
        self::assertContains('192x192', $sizes);
        self::assertContains('512x512', $sizes);
        foreach ($manifest['icons'] as $icon) {
            self::assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public'.$icon['src']);
        }
    }

    public function testServiceWorkerIsServedFromTheRoot(): void
    {
        $this->client->request('GET', '/sw.js');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('javascript', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertResponseHeaderSame('Service-Worker-Allowed', '/');
        self::assertStringContainsString('notificationclick', $this->client->getResponse()->getContent());
    }

    public function testHomeDeclaresManifestAndThemeColor(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorExists('link[rel="manifest"][href="/manifest.json"]');
        self::assertSelectorExists('meta[name="theme-color"]');
    }
}
