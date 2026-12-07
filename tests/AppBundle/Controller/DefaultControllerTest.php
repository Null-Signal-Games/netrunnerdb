<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\UserFixtures;

class DefaultControllerTest extends SmokeTestCase
{
    public function testIndex(): void
    {
        $this->assertPublicPageLoads('/', '#index_page h3', 'Last 10 decklists');
    }

    public function testAbout(): void
    {
        $this->assertPublicPageLoads('/en/about', 'div.container > h1', 'About');
    }

    public function testSearchSyntax(): void
    {
        $this->assertPublicPageLoads('/en/syntax', 'div.container > h1', 'NetrunnerDB Search Syntax');
    }
    
    public function testNewSearchSyntax(): void
    {
        $this->assertPublicPageLoads('/en/syntax_new', 'div.container > h1', 'New Search');
    }

    public function testProfileRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/user/profile');
    }

    public function testProfile(): void
    {
        $crawler = $this->assertAuthenticatedPageLoads(
            '/en/user/profile',
            UserFixtures::USER_PLURAL,
            '#title',
            'Profile'
        );
        $this->assertSame(UserFixtures::USER_PLURAL, $crawler->filter('input#username')->attr('value'));
    }

    public function testSaveProfileRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/user/profile_save', 'POST');
    }

    public function testSaveProfile(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/user/profile_save', [
            'username' => UserFixtures::USER_PLURAL,
            'email' => UserFixtures::USER_PLURAL . '@example.org',
            'resume' => 'Updated bio',
            'user_faction_code' => 'shaper',
            'share_decks' => '1',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/user/profile', $response->headers->get('Location'));
    }

    public function testSaveProfileDuplicateUsernameRedirects(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/user/profile_save', [
            'username' => UserFixtures::USER_SPIDERBRO,
            'email' => UserFixtures::USER_PLURAL . '@example.org',
            'resume' => '',
            'user_faction_code' => 'shaper',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/user/profile', $response->headers->get('Location'));
    }

    public function testValidateIntroductionRequiresLogin(): void
    {
        $this->assertRequiresLogin('/user/validate_introduction/test_intro', 'POST');
    }

    public function testValidateIntroduction(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/user/validate_introduction/test_intro');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"success":true}', (string) $response->getContent());
    }

    public function testResetIntroductionsRequiresLogin(): void
    {
        $this->assertRequiresLogin('/user/reset_introductions');
    }

    public function testResetIntroductions(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/user/reset_introductions');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"success":true}', (string) $response->getContent());
    }
}
