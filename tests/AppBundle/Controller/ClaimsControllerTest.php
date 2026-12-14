<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\OauthFixtures;

class ClaimsControllerTest extends SmokeTestCase
{
    public function testUnauthenticatedReturnsUnauthorized(): void
    {
        $this->assertPrivateApiUnauthorized(
            '/api/2.1/private/decklists/' . DecklistFixtures::DECKLIST_1_UUID . '/claims',
            'POST'
        );
    }

    public function testPostMalformedJsonReturnsBadRequest(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/2.1/private/decklists/' . DecklistFixtures::DECKLIST_1_UUID . '/claims',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{bad'
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    #[DataProvider('unknownDecklistsProvider')]
    public function testPostUnknownDecklistReturnsNotFound(string $identifier): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/2.1/private/decklists/' . $identifier . '/claims',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"name":"Smoke SC","url":"https://alwaysberunning.net/tournaments/1","rank":1,"participants":16}'
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownDecklistsProvider(): array
    {
        return [
            'unknown id' => ['999999'],
            'unknown uuid' => ['00000000-0000-4000-8000-000000000000'],
        ];
    }

    #[DataProvider('decklistIdentifiersProvider')]
    public function testCrudLifecycle(string $identifier): void
    {
        $baseUrl = '/api/2.1/private/decklists/' . $identifier . '/claims';
        $headers = [
            'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
            'CONTENT_TYPE' => 'application/json',
        ];

        $client = static::createClient();
        $client->request(
            'POST',
            $baseUrl,
            [],
            [],
            $headers,
            '{"name":"Smoke SC","url":"https://alwaysberunning.net/tournaments/1","rank":1,"participants":16}'
        );
        $postResponse = $client->getResponse();
        $this->assertSame(201, $postResponse->getStatusCode());
        $this->assertNotEmpty($postResponse->headers->get('Location'));

        $createdPayload = json_decode((string) $postResponse->getContent(), true);
        $this->assertIsArray($createdPayload);
        $this->assertSame('success', $createdPayload['status'] ?? null);
        $claim = $createdPayload['data']['claim'] ?? null;
        $this->assertIsArray($claim);
        $this->assertSame(['id', 'name', 'url', 'rank', 'participants'], array_keys($claim));
        $claimId = $claim['id'] ?? null;
        $this->assertIsInt($claimId);
        $this->assertSame('Smoke SC', $claim['name'] ?? null);
        $this->assertSame('https://alwaysberunning.net/tournaments/1', $claim['url'] ?? null);
        $this->assertSame(1, $claim['rank'] ?? null);
        $this->assertSame(16, $claim['participants'] ?? null);

        $claimUrl = $baseUrl . '/' . $claimId;

        $client->request('GET', $claimUrl, [], [], $headers);
        $getResponse = $client->getResponse();
        $this->assertSame(200, $getResponse->getStatusCode());
        $getPayload = json_decode((string) $getResponse->getContent(), true);
        $this->assertSame('success', $getPayload['status'] ?? null);
        $this->assertSame(1, $getPayload['data']['claim']['rank'] ?? null);

        $client->request(
            'PUT',
            $claimUrl,
            [],
            [],
            $headers,
            '{"name":"Smoke SC Updated","url":"https://alwaysberunning.net/tournaments/1","rank":2,"participants":16}'
        );
        $putResponse = $client->getResponse();
        $this->assertSame(200, $putResponse->getStatusCode());
        $putPayload = json_decode((string) $putResponse->getContent(), true);
        $this->assertSame('success', $putPayload['status'] ?? null);
        $this->assertSame(2, $putPayload['data']['claim']['rank'] ?? null);
        $this->assertSame('Smoke SC Updated', $putPayload['data']['claim']['name'] ?? null);

        $client->request('DELETE', $claimUrl, [], [], $headers);
        $deleteResponse = $client->getResponse();
        $this->assertSame(200, $deleteResponse->getStatusCode());
        $deletePayload = json_decode((string) $deleteResponse->getContent(), true);
        $this->assertSame('success', $deletePayload['status'] ?? null);

        $client->request('GET', $claimUrl, [], [], $headers);
        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function decklistIdentifiersProvider(): array
    {
        return [
            'by id' => [(string) DecklistFixtures::DECKLIST_1_ID],
            'by uuid' => [DecklistFixtures::DECKLIST_1_UUID],
        ];
    }

    public function testGetClaimForbiddenForWrongUserAndWrongClient(): void
    {
        $baseUrl = '/api/2.1/private/decklists/' . DecklistFixtures::DECKLIST_1_UUID . '/claims';
        $client = static::createClient();
        $client->request(
            'POST',
            $baseUrl,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_PLURAL,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"name":"Smoke SC","url":"https://alwaysberunning.net/tournaments/1","rank":1,"participants":16}'
        );
        $createdPayload = json_decode((string) $client->getResponse()->getContent(), true);
        $claimId = $createdPayload['data']['claim']['id'] ?? null;
        $this->assertIsInt($claimId);

        $claimUrl = $baseUrl . '/' . $claimId;

        $client->request('GET', $claimUrl, [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_EVIE]);
        $this->assertSame(403, $client->getResponse()->getStatusCode());

        $client->request(
            'GET',
            $claimUrl,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . OauthFixtures::TOKEN_SPIDERBRO_CLIENT2]
        );
        $this->assertResponseStatusCodeSame(403);
    }
}
