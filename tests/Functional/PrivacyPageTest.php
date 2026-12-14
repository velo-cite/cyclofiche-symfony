<?php

namespace App\Tests\Functional;

final class PrivacyPageTest extends AppWebTestCase
{
    public function testPrivacyPageExplainsHowPersonalDataIsHandled(): void
    {
        $this->client->request('GET', '/confidentialite');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Données personnelles');
        $text = $this->client->getCrawler()->filter('main')->text();
        foreach (['Bordeaux Métropole', '7 jours', 'Supprimer mon compte', 'contact@velo-cite.org', 'Mentions légales'] as $expected) {
            self::assertStringContainsString($expected, $text);
        }
    }
}
