<?php

namespace Tests\AppBundle\Controller;

class BanlistsControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $this->assertPublicPageLoads('/en/banlists', '#banlists > h1', 'Ban Lists');
    }
}
