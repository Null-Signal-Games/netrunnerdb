<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class ExportControllerTest extends SmokeTestCase
{
    public function testListComplementaryDecksRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/decks/complementary/corp');
    }

    public function testListComplementaryDecks(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/en/decks/complementary/corp');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);

        $uuids = array_column($payload, 'uuid');
        $this->assertContains(DeckFixtures::SHARED_PLURAL_CORP_DECK_UUID, $uuids);
    }

    public function testTournamentSheet(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $crawler = $client->request(
            'GET',
            '/deck/export/tournament/' . DeckFixtures::SHARED_RUNNER_DECK_UUID . '/' . DeckFixtures::SHARED_PLURAL_CORP_DECK_UUID
        );
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('Netrunner Tournament Sheet', $crawler->filter('head > title')->text());
        $content = (string) $response->getContent();
        $this->assertStringContainsString('Plural Shared Noise Deck', $content);
        $this->assertStringContainsString('Plural Shared HB Deck', $content);
    }
}
