<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Yaml\Yaml;

class ApiDocControllerTest extends SmokeTestCase
{
    public function testDoc(): void
    {
        $crawler = $this->assertPublicPageLoads('/api/2.0/doc', 'div.container > h1', 'API');
        $this->assertGreaterThan(0, $crawler->filter('a[href$="/api/doc"]')->count());
    }

    public function testSwaggerUi(): void
    {
        $crawler = $this->assertPublicPageLoads('/api/doc', 'head > title', 'API documentation');
        $this->assertGreaterThan(0, $crawler->filter('#swagger-ui')->count());
        $html = (string) $crawler->html();
        $this->assertStringContainsString('/api/2.0/openapi.yaml', $html);
        $this->assertStringContainsString('/api/doc/oauth2-redirect', $html);
        $this->assertStringNotContainsString('initOAuth', $html);
    }

    public function testOauth2RedirectHtml(): void
    {
        $crawler = $this->assertPublicPageLoads('/api/doc/oauth2-redirect', 'head > title', 'Swagger UI: OAuth2 Redirect');
        $this->assertSame(1, $crawler->filter('script[src$="oauth2-redirect.js"]')->count());
    }

    public function testOpenApiSpecEndpoint(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/2.0/openapi.yaml');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('application/yaml', (string) $response->headers->get('Content-Type'));
        $this->assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));

        $spec = Yaml::parse((string) $response->getContent());
        $this->assertIsArray($spec);
        $this->assertArrayHasKey('openapi', $spec);
        $this->assertArrayHasKey('info', $spec);
        $this->assertArrayHasKey('paths', $spec);
    }

    public function testOpenApiSpecMatchesRegisteredApi20Routes(): void
    {
        $client = static::createClient();
        /** @var RouterInterface $router */
        $router = $client->getContainer()->get('router');

        $routerOps = [];
        foreach ($router->getRouteCollection() as $route) {
            $path = $route->getPath();
            if (preg_match('#^/api/2\.0/(public|private)/#', $path) !== 1) {
                continue;
            }
            $normalizedPath = (string) preg_replace('/\{[^}]+\}/', '{}', $path);
            foreach ($route->getMethods() as $method) {
                $routerOps[] = strtoupper($method) . ' ' . $normalizedPath;
            }
        }
        $routerOps = array_values(array_unique($routerOps));
        sort($routerOps);

        $client->request('GET', '/api/2.0/openapi.yaml');
        $spec = Yaml::parse((string) $client->getResponse()->getContent());
        $this->assertIsArray($spec);
        $this->assertIsArray($spec['paths'] ?? null);

        $httpMethods = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];
        $specOps = [];
        foreach ($spec['paths'] as $path => $operations) {
            if (!is_array($operations)) {
                continue;
            }
            $normalizedPath = (string) preg_replace('/\{[^}]+\}/', '{}', (string) $path);
            foreach ($operations as $method => $operation) {
                if (!in_array(strtolower((string) $method), $httpMethods, true)) {
                    continue;
                }
                $specOps[] = strtoupper((string) $method) . ' ' . $normalizedPath;
            }
        }
        $specOps = array_values(array_unique($specOps));
        sort($specOps);

        $this->assertNotEmpty($routerOps);
        $this->assertSame($routerOps, $specOps);
    }
}
