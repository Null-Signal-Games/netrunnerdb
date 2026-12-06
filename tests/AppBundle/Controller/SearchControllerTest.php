<?php

namespace Tests\AppBundle\Controller;

class SearchControllerTest extends SmokeTestCase
{
    public function testForm(): void
    {
        $this->assertPublicPageLoads('/en/search', 'div.container h1', 'Advanced Search');
    }

    public function testZoom(): void
    {
        $this->assertPublicPageLoads('/en/card/01001', 'div.container .narrative-switchable h3.card-title', 'Noise: Hacker Extraordinaire');
    }

    public function testZoomUnknownCardReturnsNotFound(): void
    {
        $this->assertPublicPageLoads('/en/card/99999', null, null, 404);
    }

    public function testList(): void
    {
        $this->assertPublicPageLoads('/en/set/core', '#list table.rwd-table a[data-index="01001"]', 'Noise: Hacker Extraordinaire');
    }

    public function testCycle(): void
    {
        $this->assertPublicPageLoads('/en/cycle/core', '#list table.rwd-table a[data-index="01001"]', 'Noise: Hacker Extraordinaire');
    }

    public function testProcessRedirectsToFind(): void
    {
        $this->assertPublicPageRedirects('/process/?q=Noise', '/find/?q=Noise');
    }

    public function testFindMultipleResults(): void
    {
        $this->assertPublicPageLoads('/find/?q=t:event', '#list img.card-image');
    }

    public function testFindSingleResultZooms(): void
    {
        $this->assertPublicPageLoads('/find/?q=01001', 'div.container .narrative-switchable h3.card-title', 'Noise: Hacker Extraordinaire');
    }

    public function testSets(): void
    {
        $this->assertPublicPageLoads('/en/sets', '#list table.rwd-table a[data-index="core"]', 'Core Set');
    }
}
