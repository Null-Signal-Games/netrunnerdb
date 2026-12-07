<?php

namespace Tests\AppBundle\Controller;

use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class OauthControllerTest extends SmokeTestCase
{
    public function testExplorerRedirectsToInitiate(): void
    {
        $this->assertPublicPageRedirects('/oauth/explorer', '/oauth/initiate');
    }

    public function testExplorerWithSessionToken(): void
    {
        $client = static::createClient();
        /** @var SessionInterface $session */
        $session = $client->getContainer()->get('session');
        $session->set('oauth_token_response', ['access_token' => 'fixture-oauth-token']);
        $session->save();
        $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));

        $crawler = $client->request('GET', '/oauth/explorer');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('API Explorer', $crawler->filter('div.container > h1')->text());
        $this->assertStringContainsString('fixture-oauth-token', (string) $response->getContent());
    }

    public function testInitiate(): void
    {
        $this->assertPublicPageLoads('/oauth/initiate', 'div.container > h1', 'API Explorer');
    }
}
