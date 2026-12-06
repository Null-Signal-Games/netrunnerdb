<?php

namespace Tests\AppBundle\Controller;

class RotationControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $crawler = $this->assertPublicPageLoads('/en/rotation', 'div.container > h1', 'Rotation');
        $this->assertGreaterThan(1, $crawler->filter('#rotation_a option')->count());
    }
}
