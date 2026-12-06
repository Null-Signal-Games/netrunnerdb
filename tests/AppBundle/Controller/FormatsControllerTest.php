<?php

namespace Tests\AppBundle\Controller;

class FormatsControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $this->assertPublicPageLoads('/en/formats', 'div.container > h1', 'Play Formats');
    }
}
