<?php

namespace Tests\AppBundle\Controller;

class PrebuiltControllerTest extends SmokeTestCase
{
    public function testView(): void
    {
        $this->assertPublicPageLoads(
            '/en/prebuilt/2015-world-champion-corp-deck',
            'div.container h1.prebuilt-name',
            '2015 World Champion Corp Deck'
        );
    }

    public function testUnknownPrebuiltReturnsNotFound(): void
    {
        $this->assertPublicPageLoads('/en/prebuilt/not-a-prebuilt', null, null, 404);
    }
}
