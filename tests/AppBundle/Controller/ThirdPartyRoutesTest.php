<?php

namespace Tests\AppBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Client;
use Tests\AppBundle\DataFixtures\UserFixtures;

class ThirdPartyRoutesTest extends SmokeTestCase
{
    public function testFosUserProfileShowRequiresLogin(): void
    {
        $this->assertRequiresLogin('/profile/');
    }

    public function testFosUserProfileShow(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/profile/',
            UserFixtures::USER_PLURAL,
            '#main .fos_user_user_show',
            UserFixtures::USER_PLURAL
        );
    }

    public function testLogin(): void
    {
        $this->assertPublicPageLoads('/login', 'div.container #login h3#title', 'Login');
    }

    public function testRegister(): void
    {
        $this->assertPublicPageLoads('/register/', '#main form.fos_user_registration_register');
    }

    public function testResettingRequest(): void
    {
        $this->assertPublicPageLoads('/resetting/request', '#main form.fos_user_resetting_request');
    }

    public function testNelmioApiDoc(): void
    {
        $this->assertPublicPageLoads('/api/doc', 'head > title', 'API documentation');
    }

    public function testFosJsRouting(): void
    {
        $this->assertPublicPageLoads('/js/routing.js?callback=fos.Router.setData', null, 'fos.Router.setData');
    }

    public function testFormLoginSucceedsAndLogoutInvalidatesSession(): void
    {
        $client = static::createClient();
        $this->submitLoginForm($client, UserFixtures::USER_PLURAL, 'password');

        $loginResponse = $client->getResponse();
        $this->assertSame(302, $loginResponse->getStatusCode());
        $this->assertSame('http://localhost/', $loginResponse->headers->get('Location'));

        $crawler = $client->request('GET', '/profile/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString(
            UserFixtures::USER_PLURAL,
            $crawler->filter('#main .fos_user_user_show')->text()
        );

        $client->request('GET', '/en/decks');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $client->request('GET', '/logout');
        $logoutResponse = $client->getResponse();
        $this->assertSame(302, $logoutResponse->getStatusCode());
        $this->assertSame('/', $logoutResponse->headers->get('Location'));

        $client->request('GET', '/profile/');
        $afterLogoutResponse = $client->getResponse();
        $this->assertSame(302, $afterLogoutResponse->getStatusCode());
        $this->assertSame('http://localhost/login', $afterLogoutResponse->headers->get('Location'));
    }

    public function testFormLoginRejectsInvalidPassword(): void
    {
        $client = static::createClient();
        $this->submitLoginForm($client, UserFixtures::USER_PLURAL, 'wrong-password');

        $loginResponse = $client->getResponse();
        $this->assertSame(302, $loginResponse->getStatusCode());
        $this->assertSame('http://localhost/login', $loginResponse->headers->get('Location'));

        $crawler = $client->followRedirect();
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('Invalid credentials.', $crawler->filter('.alert.alert-danger')->text());

        $client->request('GET', '/profile/');
        $profileResponse = $client->getResponse();
        $this->assertSame(302, $profileResponse->getStatusCode());
        $this->assertSame('http://localhost/login', $profileResponse->headers->get('Location'));
    }

    public function testLogoutHonorsCustomRedirectTo(): void
    {
        $client = static::createClient();
        $this->submitLoginForm($client, UserFixtures::USER_PLURAL, 'password');
        $this->assertSame(302, $client->getResponse()->getStatusCode());

        $client->request('GET', '/logout?redirect_to=/en/about');
        $logoutResponse = $client->getResponse();
        $this->assertSame(302, $logoutResponse->getStatusCode());
        $this->assertSame('/en/about', $logoutResponse->headers->get('Location'));

        $client->request('GET', '/profile/');
        $profileResponse = $client->getResponse();
        $this->assertSame(302, $profileResponse->getStatusCode());
        $this->assertSame('http://localhost/login', $profileResponse->headers->get('Location'));
    }

    private function submitLoginForm(Client $client, string $username, string $password): void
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
