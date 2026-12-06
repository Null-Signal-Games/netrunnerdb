<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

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
     * Verifies a public API 2.0 JSON envelope and returns the decoded payload.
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
}
