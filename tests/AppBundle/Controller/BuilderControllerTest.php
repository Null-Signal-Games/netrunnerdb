<?php

namespace Tests\AppBundle\Controller;

class BuilderControllerTest extends SmokeTestCase
{
    public function testLegacyView(): void
    {
        // Redirects
        $this->assertPublicPageLoads('/en/deck/view/12345', null, '/en/deck/view/', 301);
    }

    public function testView(): void
    {
        $this->assertPublicPageLoads('/en/deck/view/89a92e57-c70c-4f93-976b-b3e8cd4b7c63', 'div.container.deck #btn-pnp', 'Print & Play');
    }

    public function testPrintAndPlay(): void
    {
        $this->assertPublicPageLoads('/en/print/deck/89a92e57-c70c-4f93-976b-b3e8cd4b7c63', '#btn-print', 'Print');
    }
}
