<?php

namespace Tests\AppBundle\Controller;

class InfoControllerTest extends SmokeTestCase
{
    // This will only return the basic error message until we add authenticated tests.
    public function testGetUnauthenticated(): void
    {
        $this->assertPublicPageLoads('/info', null, '{"is_authenticated":false}');
    }
}
