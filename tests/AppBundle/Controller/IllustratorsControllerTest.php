<?php

namespace Tests\AppBundle\Controller;

class IllustratorsControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $this->assertPublicPageLoads('/en/illustrators', '#illustrators > h1', 'Illustrators');
    }
}
