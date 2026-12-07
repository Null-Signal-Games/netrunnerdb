<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;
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

    public function testUserCommentsRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/user/comments');
    }

    public function testUserComments(): void
    {
        $crawler = $this->assertAuthenticatedPageLoads(
            '/en/user/comments',
            UserFixtures::USER_JOSIE,
            'div.container h3',
            'Published comments:'
        );
        $this->assertStringContainsString('Great fixture decklist!', $crawler->filter('body')->text());
    }

    public function testActivityRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/activity');
    }

    public function testActivity(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/activity',
            UserFixtures::USER_PLURAL,
            'div.container h1',
            'Latest activity'
        );
    }

    public function testCanPublishRequiresLogin(): void
    {
        $this->assertRequiresLogin('/deck/can_publish/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
    }

    public function testCanPublishOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/deck/can_publish/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('allowed', $payload);
        $this->assertArrayHasKey('message', $payload);
    }

    public function testCanPublishOtherUsersDeckForbidden(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/deck/can_publish/' . DeckFixtures::SHARED_CORP_DECK_UUID,
            UserFixtures::USER_PLURAL,
            null,
            null,
            403
        );
    }
}
