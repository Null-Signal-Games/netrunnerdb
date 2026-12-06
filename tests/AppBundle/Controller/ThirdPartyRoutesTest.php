<?php

namespace Tests\AppBundle\Controller;

class ThirdPartyRoutesTest extends SmokeTestCase
{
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
