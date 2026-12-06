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
}
