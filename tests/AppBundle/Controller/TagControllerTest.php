<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class TagControllerTest extends SmokeTestCase
{
    #[DataProvider('requiresLoginProvider')]
    public function testRequiresLogin(string $url): void
    {
        $this->assertRequiresLogin($url, 'POST');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function requiresLoginProvider(): array
    {
        return [
            'add' => ['/tag/add'],
            'remove' => ['/tag/remove'],
            'clear' => ['/tag/clear'],
        ];
    }

    public function testAddTags(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/tag/add', [
            'uuids' => [DeckFixtures::SHARED_RUNNER_DECK_UUID],
            'tags' => ['smoke-tag'],
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['success'] ?? null);
        $this->assertContains('smoke-tag', $payload['tags'][DeckFixtures::SHARED_RUNNER_DECK_UUID] ?? []);
    }

    public function testRemoveTags(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/tag/remove', [
            'uuids' => [DeckFixtures::SHARED_RUNNER_DECK_UUID],
            'tags' => ['anarch'],
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['success'] ?? null);
        $this->assertNotContains('anarch', $payload['tags'][DeckFixtures::SHARED_RUNNER_DECK_UUID] ?? []);
    }

    public function testClearTags(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/tag/clear', [
            'uuids' => [DeckFixtures::SHARED_RUNNER_DECK_UUID],
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['success'] ?? null);
        $this->assertSame([], $payload['tags'][DeckFixtures::SHARED_RUNNER_DECK_UUID] ?? null);
    }

    public function testAddTagsIgnoresOtherUsersDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/tag/add', [
            'uuids' => [DeckFixtures::SHARED_RUNNER_DECK_UUID],
            'tags' => ['hacked'],
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['success'] ?? null);
        $this->assertArrayNotHasKey('tags', $payload);
    }
}
