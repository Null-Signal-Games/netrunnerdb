<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Client;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Tests\AppBundle\DataFixtures\UserFixtures;

abstract class SmokeTestCase extends WebTestCase
{
    // Verifies that an unauthenticated URL will load with expected content and status.
    protected function assertPublicPageLoads(
        string $url,
        ?string $selector = null,
        ?string $expectedText = null,
        int $expectedStatus = 200
    ): Crawler {
        $client = static::createClient();
        $crawler = $client->request('GET', $url);

        return $this->assertPageResponse($client, $crawler, $url, $selector, $expectedText, $expectedStatus);
    }

    /**
     * Creates a test client authenticated on the `main` firewall for the given fixture username.
     */
    protected function createAuthenticatedClient(string $username = UserFixtures::USER_PLURAL): Client
    {
        $client = static::createClient();
        $container = $client->getContainer();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get('doctrine.orm.entity_manager');
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        $this->assertInstanceOf(User::class, $user, sprintf('Fixture user "%s" was not found', $username));

        /** @var SessionInterface $session */
        $session = $container->get('session');
        $token = new UsernamePasswordToken($user, null, 'main', $user->getRoles());
        $session->set('_security_main', serialize($token));
        $session->save();

        $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));

        return $client;
    }

    /**
     * Verifies that an authenticated URL loads with the expected status and content.
     */
    protected function assertAuthenticatedPageLoads(
        string $url,
        string $username = UserFixtures::USER_PLURAL,
        ?string $selector = null,
        ?string $expectedText = null,
        int $expectedStatus = 200
    ): Crawler {
        $client = $this->createAuthenticatedClient($username);
        $crawler = $client->request('GET', $url);

        return $this->assertPageResponse($client, $crawler, $url, $selector, $expectedText, $expectedStatus);
    }

    /**
     * Verifies that an anonymous request redirects to the login page.
     */
    protected function assertRequiresLogin(string $url, string $method = 'GET'): void
    {
        $client = static::createClient();
        $client->request($method, $url);
        $response = $client->getResponse();

        $this->assertSame(
            302,
            $response->getStatusCode(),
            sprintf('Expected HTTP 302 for anonymous %s %s', $method, $url)
        );
        $this->assertSame(
            'http://localhost/login',
            $response->headers->get('Location'),
            sprintf('Unexpected redirect Location for anonymous %s %s', $method, $url)
        );
    }

    private function assertPageResponse(
        Client $client,
        Crawler $crawler,
        string $url,
        ?string $selector,
        ?string $expectedText,
        int $expectedStatus
    ): Crawler {
        $response = $client->getResponse();

        $this->assertSame(
            $expectedStatus,
            $response->getStatusCode(),
            sprintf('Expected HTTP %d for GET %s', $expectedStatus, $url)
        );

        if ($selector !== null) {
            $nodes = $crawler->filter($selector);
            $this->assertGreaterThan(
                0,
                $nodes->count(),
                sprintf('Expected selector "%s" to exist on %s', $selector, $url)
            );
            if ($expectedText !== null) {
                $this->assertStringContainsString($expectedText, $nodes->text());
            }
        } elseif ($expectedText !== null) {
            $this->assertStringContainsString($expectedText, (string) $response->getContent());
        }

        return $crawler;
    }

    // Verifies that an unauthenticated URL redirects with the expected status and Location header.
    protected function assertPublicPageRedirects(
        string $url,
        string $expectedLocation,
        int $expectedStatus = 302
    ): void {
        $client = static::createClient();
        $client->request('GET', $url);
        $response = $client->getResponse();

        $this->assertSame(
            $expectedStatus,
            $response->getStatusCode(),
            sprintf('Expected HTTP %d for GET %s', $expectedStatus, $url)
        );
        $this->assertSame(
            $expectedLocation,
            $response->headers->get('Location'),
            sprintf('Unexpected redirect Location for GET %s', $url)
        );
    }

    /**
     * Verifies a public API 2.0 JSON request and returns the JSON payload.
     *
     * @return array<string, mixed>
     */
    protected function assertPublicApiResponse(
        string $url,
        bool $expectedSuccess = true,
        ?int $expectedTotal = null,
        ?int $minTotal = null
    ): array {
        $client = static::createClient();
        $client->request('GET', $url);
        $response = $client->getResponse();

        $this->assertSame(
            200,
            $response->getStatusCode(),
            sprintf('Expected HTTP 200 for GET %s', $url)
        );
        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
            sprintf('Expected JSON Content-Type for GET %s', $url)
        );
        $this->assertSame(
            '*',
            $response->headers->get('Access-Control-Allow-Origin'),
            sprintf('Expected CORS Access-Control-Allow-Origin: * for GET %s', $url)
        );

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload, sprintf('Expected JSON object response for GET %s', $url));
        $this->assertSame('2.0', $payload['version_number'] ?? null);
        $this->assertSame($expectedSuccess, $payload['success'] ?? null);
        $this->assertArrayHasKey('last_updated', $payload);
        $this->assertArrayHasKey('data', $payload);
        $this->assertIsArray($payload['data']);
        $this->assertArrayHasKey('total', $payload);
        $this->assertIsInt($payload['total']);
        $this->assertSame(count($payload['data']), $payload['total']);

        if ($expectedTotal !== null) {
            $this->assertSame($expectedTotal, $payload['total']);
        }
        if ($minTotal !== null) {
            $this->assertGreaterThanOrEqual($minTotal, $payload['total']);
        }

        return $payload;
    }

    /**
     * Verifies a public API 2.0 failure payload returned by prepareFailedResponse().
     */
    protected function assertPublicApiFailure(
        string $url,
        string $expectedMessage,
        int $expectedStatus = 200
    ): void {
        $client = static::createClient();
        $client->request('GET', $url);
        $response = $client->getResponse();

        $this->assertSame(
            $expectedStatus,
            $response->getStatusCode(),
            sprintf('Expected HTTP %d for GET %s', $expectedStatus, $url)
        );
        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
            sprintf('Expected JSON Content-Type for GET %s', $url)
        );

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload, sprintf('Expected JSON object response for GET %s', $url));
        $this->assertSame('2.0', $payload['version_number'] ?? null);
        $this->assertSame(false, $payload['success'] ?? null);
        $this->assertSame($expectedMessage, $payload['msg'] ?? null);
    }

    /**
     * Verifies HTTP Last-Modified / If-Modified-Since conditional 304 caching.
     */
    protected function assertPublicApiNotModified(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode(), sprintf('Expected HTTP 200 for GET %s', $url));
        $lastModified = $response->headers->get('Last-Modified');
        $this->assertNotEmpty($lastModified, sprintf('Expected Last-Modified header for GET %s', $url));

        $conditionalClient = static::createClient();
        $conditionalClient->request('GET', $url, [], [], ['HTTP_IF_MODIFIED_SINCE' => $lastModified]);
        $conditionalResponse = $conditionalClient->getResponse();

        $this->assertSame(
            304,
            $conditionalResponse->getStatusCode(),
            sprintf('Expected HTTP 304 for conditional GET %s', $url)
        );
        $this->assertSame('', (string) $conditionalResponse->getContent());
    }

    /**
     * Verifies a private API 2.0 JSON request using a Bearer OAuth token and returns the JSON payload.
     *
     * @return array<string, mixed>
     */
    protected function assertPrivateApiResponse(
        string $url,
        string $token,
        string $method = 'GET',
        ?string $body = null,
        ?int $expectedTotal = null,
        ?int $minTotal = null
    ): array {
        $client = static::createClient();
        $client->request(
            $method,
            $url,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
                'CONTENT_TYPE' => 'application/json',
            ],
            $body
        );
        $response = $client->getResponse();

        $this->assertSame(
            200,
            $response->getStatusCode(),
            sprintf('Expected HTTP 200 for %s %s', $method, $url)
        );
        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
            sprintf('Expected JSON Content-Type for %s %s', $method, $url)
        );
        $this->assertStringContainsString(
            'private',
            (string) $response->headers->get('Cache-Control'),
            sprintf('Expected private Cache-Control header for %s %s', $method, $url)
        );

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload, sprintf('Expected JSON object response for %s %s', $method, $url));
        $this->assertSame('2.0', $payload['version_number'] ?? null);
        $this->assertTrue($payload['success'] ?? null);
        $this->assertArrayHasKey('data', $payload);
        $this->assertIsArray($payload['data']);
        $this->assertArrayHasKey('total', $payload);
        $this->assertIsInt($payload['total']);
        $this->assertSame(count($payload['data']), $payload['total']);

        if ($expectedTotal !== null) {
            $this->assertSame($expectedTotal, $payload['total']);
        }
        if ($minTotal !== null) {
            $this->assertGreaterThanOrEqual($minTotal, $payload['total']);
        }

        return $payload;
    }

    /**
     * Verifies a private API 2.0 failure payload returned by prepareFailedResponse().
     */
    protected function assertPrivateApiFailure(
        string $url,
        string $token,
        string $expectedMessage,
        string $method = 'POST',
        ?string $body = null,
        string $contentType = 'application/json'
    ): void {
        $client = static::createClient();
        $client->request(
            $method,
            $url,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
                'CONTENT_TYPE' => $contentType,
            ],
            $body
        );
        $response = $client->getResponse();

        $this->assertSame(
            200,
            $response->getStatusCode(),
            sprintf('Expected HTTP 200 for %s %s', $method, $url)
        );
        $this->assertStringContainsString(
            'application/json',
            (string) $response->headers->get('Content-Type'),
            sprintf('Expected JSON Content-Type for %s %s', $method, $url)
        );
        $this->assertStringContainsString(
            'private',
            (string) $response->headers->get('Cache-Control'),
            sprintf('Expected private Cache-Control header for %s %s', $method, $url)
        );

        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload, sprintf('Expected JSON object response for %s %s', $method, $url));
        $this->assertSame('2.0', $payload['version_number'] ?? null);
        $this->assertFalse($payload['success'] ?? null);
        $this->assertSame($expectedMessage, $payload['msg'] ?? null);
    }

    /**
     * Verifies a private API endpoint rejects missing, invalid, or expired tokens with HTTP 401.
     */
    protected function assertPrivateApiUnauthorized(
        string $url,
        string $method = 'GET',
        ?string $token = null
    ): void {
        $client = static::createClient();
        $server = [];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        $client->request($method, $url, [], [], $server);

        $this->assertSame(
            401,
            $client->getResponse()->getStatusCode(),
            sprintf('Expected HTTP 401 for %s %s', $method, $url)
        );
    }

    /**
     * Loads /login, verifies the CSRF token field is present, and submits credentials.
     */
    protected function submitLoginForm(Client $client, string $username, string $password): void
    {
        $crawler = $client->request('GET', '/login');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $csrfNode = $crawler->filter('#login form input[name="_csrf_token"]');
        $this->assertGreaterThan(0, $csrfNode->count());
        $this->assertNotEmpty($csrfNode->attr('value'));

        $form = $crawler->filter('#login form')->form([
            '_username' => $username,
            '_password' => $password,
        ]);
        $client->submit($form);
    }
}
