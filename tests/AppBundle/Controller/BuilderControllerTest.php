<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;

class BuilderControllerTest extends SmokeTestCase
{
    public function testLegacyView(): void
    {
        $this->assertPublicPageRedirects(
            '/en/deck/view/' . DeckFixtures::SHARED_RUNNER_DECK_ID,
            '/en/deck/view/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            301
        );
    }

    public function testView(): void
    {
        $this->assertPublicPageLoads(
            '/en/deck/view/' . DeckFixtures::SHARED_CORP_DECK_UUID,
            'div.container.deck h1',
            'Spiderbro Shared HB Deck'
        );
    }

    public function testViewPrivateDeckReturnsNotFound(): void
    {
        $this->assertPublicPageLoads(
            '/en/deck/view/' . DeckFixtures::PRIVATE_RUNNER_DECK_UUID,
            null,
            null,
            404
        );
    }

    public function testPrintAndPlay(): void
    {
        $this->assertPublicPageLoads(
            '/en/print/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            '#pnp-text-area',
            'Noise: Hacker Extraordinaire'
        );
    }

    public function testPrintAndPlayPrivateDeckDoesNotLeakCards(): void
    {
        $crawler = $this->assertPublicPageLoads(
            '/en/print/deck/' . DeckFixtures::PRIVATE_RUNNER_DECK_UUID,
            '#pnp-text-area'
        );
        $this->assertSame('', trim($crawler->filter('#pnp-text-area')->text()));
    }
}
