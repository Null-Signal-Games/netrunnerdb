<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class SocialControllerTest extends SmokeTestCase
{
    public function testLegacyView(): void
    {
        $this->assertPublicPageRedirects(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_ID,
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            301
        );
    }

    public function testView(): void
    {
        $this->assertPublicPageLoads(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            'div.container.decklist h1.decklist-name',
            'Fixture Noise Decklist'
        );
    }

    public function testTextExport(): void
    {
        $this->assertPublicPageLoads(
            '/decklist/export/text/' . DecklistFixtures::DECKLIST_1_UUID,
            null,
            'influence spent'
        );
    }

    public function testOctgnExport(): void
    {
        $this->assertPublicPageLoads(
            '/decklist/export/octgn/' . DecklistFixtures::DECKLIST_1_UUID,
            null,
            '<section name="Identity">'
        );
    }

    public function testProfileByUsernameRedirects(): void
    {
        $this->assertPublicPageRedirects(
            '/profile/' . UserFixtures::USER_PLURAL,
            '/en/profile/' . UserFixtures::ID_PLURAL . '/' . UserFixtures::USER_PLURAL
        );
    }

    public function testProfile(): void
    {
        $this->assertPublicPageLoads(
            '/en/profile/' . UserFixtures::ID_PLURAL . '/' . UserFixtures::USER_PLURAL,
            'div.container .jumbotron h1',
            UserFixtures::USER_PLURAL
        );
    }

    public function testComments(): void
    {
        $crawler = $this->assertPublicPageLoads('/en/deckcomments', 'div.container h3', 'Decklist comments:');
        $this->assertStringContainsString('Great fixture decklist!', $crawler->filter('div.container table')->text());
    }

    public function testDonators(): void
    {
        $crawler = $this->assertPublicPageLoads('/en/donators', 'div.container.decklists h1', 'The Gracious Donators');
        $this->assertStringContainsString(UserFixtures::USER_PLURAL, $crawler->filter('div.container.decklists ul')->text());
    }

    public function testPrintAndPlayEmpty(): void
    {
        $this->assertPublicPageLoads('/en/print/', '#btn-print', 'Print');
    }

    public function testPrintAndPlayDecklist(): void
    {
        $this->assertPublicPageLoads(
            '/en/print/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            '#pnp-text-area',
            'Noise: Hacker Extraordinaire'
        );
    }
}
