<?php

namespace Tests\AppBundle\Controller;

class RulingControllerTest extends SmokeTestCase
{
    public function testList(): void
    {
        $this->assertPublicPageLoads('/en/rulings', 'div.container.rulings > h1', 'Rulings');
    }
}
