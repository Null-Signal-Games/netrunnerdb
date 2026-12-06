<?php

namespace Tests\AppBundle\Controller;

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
}
