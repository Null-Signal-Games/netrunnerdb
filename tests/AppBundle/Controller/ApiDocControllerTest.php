<?php

namespace Tests\AppBundle\Controller;

class ApiDocControllerTest extends SmokeTestCase
{
    public function testDoc(): void
    {
        $this->assertPublicPageLoads('/api/2.0/doc', 'div.container > h1', 'API');
    }
}
