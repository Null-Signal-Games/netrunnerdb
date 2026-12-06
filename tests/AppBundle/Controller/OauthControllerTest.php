<?php

namespace Tests\AppBundle\Controller;

class OauthControllerTest extends SmokeTestCase
{
    public function testExplorerRedirectsToInitiate(): void
    {
        $this->assertPublicPageRedirects('/oauth/explorer', '/oauth/initiate');
    }

    public function testInitiate(): void
    {
        $this->assertPublicPageLoads('/oauth/initiate', 'div.container > h1', 'API Explorer');
    }
}
