<?php

namespace Tests\AppBundle\Controller;

class SearchNewControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $this->assertPublicPageLoads('/search_new/', '#list h2', 'New Search');
    }
}
