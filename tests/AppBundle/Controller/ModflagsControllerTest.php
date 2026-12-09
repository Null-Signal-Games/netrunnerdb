<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\ModflagFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class ModflagsControllerTest extends SmokeTestCase
{
    public function testGetRequiresLogin(): void
    {
        $this->assertRequiresLogin('/modflags');
    }

    public function testGetForbiddenForRegularUser(): void
    {
        $this->assertAuthenticatedPageLoads('/modflags', UserFixtures::USER_SPIDERBRO, null, null, 403);
    }

    public function testGetAsModerator(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/modflags');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertGreaterThanOrEqual(1, $payload['count'] ?? 0);
        $this->assertSame(['id', 'reason'], array_keys($payload['data'][0]));
        $this->assertSame(ModflagFixtures::MODFLAG_REASON, $payload['data'][0]['reason'] ?? null);
    }
}
