<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class BuilderControllerTest extends SmokeTestCase
{
    /**
     * @dataProvider requiresLoginProvider
     */
    public function testRequiresLogin(string $url): void
    {
        $this->assertRequiresLogin($url);
    }

    /**
     * Verify that these paths all require a logged in user.
     * 
     * 
     * @return array<string, array{string}>
     */
    public function requiresLoginProvider(): array
    {
        return [
            'decks list' => ['/en/decks'],
            'new runner deck' => ['/en/deck/new/runner'],
            'initbuild' => ['/en/deck/build/01001'],
            'import' => ['/en/deck/import'],
            'edit deck' => ['/en/deck/edit/' . DeckFixtures::SHARED_RUNNER_DECK_UUID],
            'download all' => ['/deck/export/all'],
            'text export' => ['/deck/export/text/' . DeckFixtures::SHARED_RUNNER_DECK_UUID],
            'octgn export' => ['/deck/export/octgn/' . DeckFixtures::SHARED_RUNNER_DECK_UUID],
        ];
    }

    public function testList(): void
    {
        $crawler = $this->assertAuthenticatedPageLoads(
            '/en/decks',
            UserFixtures::USER_PLURAL,
            'head > title',
            'My Decks'
        );
        $this->assertStringContainsString('Plural Shared Noise Deck', $crawler->filter('body')->text());
    }

    /**
     * @dataProvider buildformSidesProvider
     */
    public function testBuildform(string $side): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/new/' . $side,
            UserFixtures::USER_PLURAL,
            'head > title',
            'New deck'
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public function buildformSidesProvider(): array
    {
        return [
            'runner' => ['runner'],
            'corp' => ['corp'],
        ];
    }

    public function testInitbuild(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/build/01001',
            UserFixtures::USER_PLURAL,
            'head > title',
            'Deckbuilder'
        );
    }

    public function testImport(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/import',
            UserFixtures::USER_PLURAL,
            'head > title',
            'Import a deck'
        );
    }

    public function testEditOwnDeck(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/edit/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            UserFixtures::USER_PLURAL,
            null,
            'Plural Shared Noise Deck'
        );
    }

    public function testEditOtherUsersDeckForbidden(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/edit/' . DeckFixtures::SHARED_CORP_DECK_UUID,
            UserFixtures::USER_PLURAL,
            null,
            null,
            403
        );
    }

    public function testViewOwnPrivateDeck(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/deck/view/' . DeckFixtures::PRIVATE_RUNNER_DECK_UUID,
            UserFixtures::USER_EVIE,
            'div.container.deck h1',
            'Evie Private Runner Deck'
        );
    }

    public function testPrintAndPlayOwnPrivateDeck(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/print/deck/' . DeckFixtures::PRIVATE_RUNNER_DECK_UUID,
            UserFixtures::USER_EVIE,
            '#pnp-text-area',
            'Noise: Hacker Extraordinaire'
        );
    }

    public function testTextExportOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/deck/export/text/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Noise: Hacker Extraordinaire', (string) $response->getContent());
    }

    public function testTextExportOtherUsersDeckForbidden(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/deck/export/text/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            UserFixtures::USER_SPIDERBRO,
            null,
            null,
            403
        );
    }

    public function testOctgnExportOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/deck/export/octgn/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/octgn', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<section name="Identity">', (string) $response->getContent());
    }

    public function testOctgnExportOtherUsersDeckForbidden(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/deck/export/octgn/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            UserFixtures::USER_SPIDERBRO,
            null,
            null,
            403
        );
    }

    public function testDownloadAll(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/deck/export/all');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/zip', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', (string) $response->getContent());
    }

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
