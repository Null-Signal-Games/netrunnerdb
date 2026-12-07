<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\OauthFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class PrivateApi20ControllerTest extends SmokeTestCase
{
    /**
     * @dataProvider endpointsProvider
     */
    public function testEndpointsRequireToken(string $url, string $method): void
    {
        $this->assertPrivateApiUnauthorized($url, $method);
    }

    /**
     * @dataProvider endpointsProvider
     */
    public function testEndpointsRejectInvalidToken(string $url, string $method): void
    {
        $this->assertPrivateApiUnauthorized($url, $method, 'invalid-token');
    }

    /**
     * @dataProvider endpointsProvider
     */
    public function testEndpointsRejectExpiredToken(string $url, string $method): void
    {
        $this->assertPrivateApiUnauthorized($url, $method, OauthFixtures::TOKEN_EXPIRED);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function endpointsProvider(): array
    {
        return [
            'account info' => ['/api/2.0/private/account/info', 'GET'],
            'decks' => ['/api/2.0/private/decks', 'GET'],
            'deck by id' => ['/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_ID, 'GET'],
            'deck by uuid' => ['/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, 'GET'],
            'decklists' => ['/api/2.0/private/decklists', 'GET'],
            'deck save' => ['/api/2.0/private/deck/save', 'POST'],
            'deck publish' => ['/api/2.0/private/deck/publish', 'POST'],
        ];
    }

    public function testAccountInfo(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/account/info',
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $info = $payload['data'][0];
        $this->assertSame(UserFixtures::ID_PLURAL, $info['id']);
        $this->assertSame(UserFixtures::USER_PLURAL, $info['username']);
        $this->assertSame(UserFixtures::USER_PLURAL . '@example.org', $info['email']);
        $this->assertSame(500, $info['reputation']);
        $this->assertTrue($info['sharing']);
    }

    public function testDecks(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/decks',
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            null,
            3
        );

        $uuids = array_column($payload['data'], 'uuid');
        $this->assertContains(DeckFixtures::SHARED_RUNNER_DECK_UUID, $uuids);
    }

    public function testDecksReturnsPrivateDeckForOwner(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/decks',
            OauthFixtures::TOKEN_EVIE,
            'GET',
            null,
            1
        );

        $this->assertSame(DeckFixtures::PRIVATE_RUNNER_DECK_UUID, $payload['data'][0]['uuid']);
    }

    public function testLoadDeckById(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_ID,
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $this->assertSame(DeckFixtures::SHARED_RUNNER_DECK_UUID, $payload['data'][0]['uuid']);
        $this->assertSame([], $payload['data'][0]['history']);
    }

    public function testLoadDeckByUuid(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $this->assertSame(DeckFixtures::SHARED_RUNNER_DECK_ID, $payload['data'][0]['id']);
        $this->assertSame([], $payload['data'][0]['history']);
    }

    public function testLoadDeckByIdWithHistory(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_ID . '?include_history=1',
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $history = $payload['data'][0]['history'];
        $this->assertIsArray($history);
        $this->assertNotEmpty($history);
        $firstEntry = array_values($history)[0];
        $this->assertSame(['01050' => 1], $firstEntry);
    }

    public function testLoadDeckByUuidWithHistory(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID . '?include_history=1',
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $history = $payload['data'][0]['history'];
        $this->assertIsArray($history);
        $this->assertNotEmpty($history);
        $firstEntry = array_values($history)[0];
        $this->assertSame(['01050' => 1], $firstEntry);
    }

    /**
     * @dataProvider inaccessibleDecksProvider
     */
    public function testLoadDeckOtherUsersOrMissingNotFound(string $identifier): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/api/2.0/private/deck/' . $identifier,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL]
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public function inaccessibleDecksProvider(): array
    {
        return [
            'other user id' => [(string) DeckFixtures::SHARED_CORP_DECK_ID],
            'other user uuid' => [DeckFixtures::SHARED_CORP_DECK_UUID],
            'missing id' => ['999999'],
            'missing uuid' => ['00000000-0000-4000-8000-000000000000'],
        ];
    }

    public function testDecklists(): void
    {
        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/decklists',
            OauthFixtures::TOKEN_PLURAL,
            'GET',
            null,
            1
        );

        $this->assertSame(DecklistFixtures::DECKLIST_1_UUID, $payload['data'][0]['uuid']);
    }

    /**
     * @dataProvider saveDeckValidationFailuresProvider
     */
    public function testSaveDeckValidationFailures(
        string $body,
        string $expectedMessage,
        string $contentType = 'application/json'
    ): void {
        $this->assertPrivateApiFailure(
            '/api/2.0/private/deck/save',
            OauthFixtures::TOKEN_PLURAL,
            $expectedMessage,
            'POST',
            $body,
            $contentType
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2?: string}>
     */
    public function saveDeckValidationFailuresProvider(): array
    {
        return [
            'malformed json' => ['{bad', 'Request body is not proper JSON [error code 4].', 'text/plain'],
            'missing deck_id' => ['{}', 'Missing deck_id parameter.'],
            'missing name' => ['{"deck_id":0,"name":"","content":{"01001":1}}', "Missing parameter 'name'."],
            'empty content' => ['{"deck_id":0,"name":"Test","content":[]}', "Missing parameter 'content'."],
        ];
    }

    public function testSaveDeckCreateNew(): void
    {
        $body = (string) json_encode([
            'deck_id' => 0,
            'name' => 'API Created Deck',
            'description' => 'Created via private API',
            'tags' => 'anarch',
            'content' => ['01001' => 1, '01050' => 3],
        ]);

        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/save',
            OauthFixtures::TOKEN_PLURAL,
            'POST',
            $body,
            1
        );

        $this->assertSame('API Created Deck', $payload['data'][0]['name']);
        $this->assertNotEmpty($payload['data'][0]['uuid']);
    }

    public function testSaveDeckUpdateExisting(): void
    {
        $body = (string) json_encode([
            'deck_id' => DeckFixtures::SHARED_RUNNER_DECK_ID,
            'name' => 'API Updated Deck',
            'description' => 'Updated via private API',
            'tags' => 'anarch',
            'content' => ['01001' => 1, '01002' => 3, '01050' => 3],
        ]);

        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/save',
            OauthFixtures::TOKEN_PLURAL,
            'POST',
            $body,
            1
        );

        $this->assertSame(DeckFixtures::SHARED_RUNNER_DECK_ID, $payload['data'][0]['id']);
        $this->assertSame('API Updated Deck', $payload['data'][0]['name']);
    }

    public function testSaveDeckOtherUsersDeckNotFound(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/2.0/private/deck/save',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
                'CONTENT_TYPE' => 'application/json',
            ],
            (string) json_encode([
                'deck_id' => DeckFixtures::SHARED_CORP_DECK_ID,
                'name' => 'Hijack',
                'content' => ['01054' => 1],
            ])
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * @dataProvider publishDeckValidationFailuresProvider
     */
    public function testPublishDeckValidationFailures(
        string $body,
        string $expectedMessage,
        string $contentType = 'application/json'
    ): void {
        $this->assertPrivateApiFailure(
            '/api/2.0/private/deck/publish',
            OauthFixtures::TOKEN_PLURAL,
            $expectedMessage,
            'POST',
            $body,
            $contentType
        );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2?: string}>
     */
    public function publishDeckValidationFailuresProvider(): array
    {
        return [
            'malformed json' => ['{bad', 'Request body is not proper JSON [error code 4].', 'text/plain'],
            'missing deck_id' => ['{}', 'Missing deck_id parameter.'],
        ];
    }

    public function testPublishDeckOtherUsersDeckNotFound(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/2.0/private/deck/publish',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
                'CONTENT_TYPE' => 'application/json',
            ],
            (string) json_encode(['deck_id' => DeckFixtures::SHARED_CORP_DECK_ID])
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    // TODO(plural): add more tests for illegal decks.
    public function testPublishDeckAndDuplicateRejected(): void
    {
        $body = (string) json_encode([
            'deck_id' => DeckFixtures::LEGAL_RUNNER_DECK_ID,
            'name' => 'API Published Legal Noise',
            'description' => 'Published via API',
        ]);

        $payload = $this->assertPrivateApiResponse(
            '/api/2.0/private/deck/publish',
            OauthFixtures::TOKEN_PLURAL,
            'POST',
            $body,
            1
        );
        $this->assertSame('API Published Legal Noise', $payload['data'][0]['name']);

        $this->assertPrivateApiFailure(
            '/api/2.0/private/deck/publish',
            OauthFixtures::TOKEN_PLURAL,
            'A decklist with this content already exists.',
            'POST',
            $body
        );
    }
}
