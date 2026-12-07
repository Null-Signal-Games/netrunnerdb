<?php

namespace Tests\AppBundle\Controller;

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
}
