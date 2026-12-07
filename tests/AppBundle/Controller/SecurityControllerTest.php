<?php

namespace Tests\AppBundle\Controller;

use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Tests\AppBundle\DataFixtures\UserFixtures;

class SecurityControllerTest extends SmokeTestCase
{
    public function testLogin(): void
    {
        $this->assertPublicPageLoads(
            '/oauth/v2/auth_login',
            'div.container h3.panel-title',
            'NetrunnerDB Authentication'
        );
    }

    public function testOauthLoginValidCredentials(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/oauth/v2/auth_login');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('form#login')->form([
            '_username' => UserFixtures::USER_PLURAL,
            '_password' => 'password',
        ]);
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/', $response->headers->get('Location'));

        /** @var SessionInterface $session */
        $session = $client->getContainer()->get('session');
        $this->assertTrue($session->has('_security_oauth_authorize'));
    }

    public function testOauthLoginInvalidCredentials(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/oauth/v2/auth_login');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('form#login')->form([
            '_username' => UserFixtures::USER_PLURAL,
            '_password' => 'wrong-password',
        ]);
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/oauth/v2/auth_login', $response->headers->get('Location'));

        $crawler = $client->followRedirect();
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('Invalid credentials.', $crawler->filter('.alert.alert-danger')->text());
    }
}
