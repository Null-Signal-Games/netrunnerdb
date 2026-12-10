<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class BuilderControllerTest extends SmokeTestCase
{
    #[DataProvider('requiresLoginProvider')]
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
    public static function requiresLoginProvider(): array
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

    #[DataProvider('buildformSidesProvider')]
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
    public static function buildformSidesProvider(): array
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

    // TODO: Add tests for BuilderController::fileimportAction (/en/deck/fileimport) and uploadallAction (/deck/import/all) (requires fileinfo MIME sniffing with real text/ZIP UploadedFile).

    #[DataProvider('mutatingRoutesRequireLoginProvider')]
    public function testMutatingRoutesRequireLogin(string $url, string $method): void
    {
        $this->assertRequiresLogin($url, $method);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mutatingRoutesRequireLoginProvider(): array
    {
        return [
            'save' => ['/en/deck/save', 'POST'],
            'autosave' => ['/deck/autosave/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, 'POST'],
            'duplicate' => ['/en/deck/duplicate/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, 'GET'],
            'copy' => ['/en/deck/copy/' . DecklistFixtures::DECKLIST_1_UUID, 'POST'],
            'delete' => ['/en/deck/delete', 'POST'],
            'delete_list' => ['/en/deck/delete_list', 'POST'],
            'meteorimport' => ['/en/deck/meteorimport', 'POST'],
        ];
    }

    public function testSaveNewDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/save', [
            'name' => 'Smoke Saved Deck',
            'content' => (string) json_encode(['01001' => 1, '01050' => 3]),
            'description' => 'Notes',
            'tags' => 'anarch',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testSaveUpdateOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/save', [
            'id' => DeckFixtures::SHARED_RUNNER_DECK_ID,
            'name' => 'Renamed Noise Deck',
            'content' => (string) json_encode(['01001' => 1, '01050' => 3]),
            'description' => 'Updated',
            'tags' => 'anarch',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testSaveEmptyContentReturnsMessage(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/save', [
            'name' => 'Empty',
            'content' => '{}',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Cannot import empty deck', (string) $response->getContent());
    }

    public function testSaveOtherUsersDeckForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/save', [
            'id' => DeckFixtures::SHARED_CORP_DECK_ID,
            'name' => 'Hijack',
            'content' => '{"01054":1}',
        ]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testAutosaveOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/deck/autosave/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, [
            'diff' => '[{"01050":1},{}]',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNotEmpty((string) $response->getContent());
    }

    public function testAutosaveOtherUsersDeckForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/deck/autosave/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, [
            'diff' => '[{"01050":1},{}]',
        ]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testAutosaveInvalidDiffReturnsBadRequest(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/deck/autosave/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, [
            'diff' => '[]',
        ]);

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testDuplicateOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/en/deck/duplicate/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testDuplicateOtherUsersDeckForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('GET', '/en/deck/duplicate/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testCopyDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/copy/' . DecklistFixtures::DECKLIST_1_UUID);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testDeleteOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/delete', [
            'deck_uuid' => DeckFixtures::SHARED_PLURAL_CORP_DECK_UUID,
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testDeleteOtherUsersDeckForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/en/deck/delete', [
            'deck_uuid' => DeckFixtures::SHARED_RUNNER_DECK_UUID,
        ]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testDeleteList(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/delete_list', [
            'uuids' => DeckFixtures::SHARED_PLURAL_CORP_DECK_UUID,
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }

    public function testMeteorImportInvalidUrlRedirects(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/meteorimport', [
            'urlmeteor' => 'https://example.com/not-meteor',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decks', $response->headers->get('Location'));
    }
}
