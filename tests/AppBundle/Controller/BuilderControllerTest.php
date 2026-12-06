<?php

use Tests\AppBundle\DataFixtures\DeckFixtures;

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DeckFixtures;

class BuilderControllerTest extends SmokeTestCase
{
    public function testLegacyView(): void
    {
        // Redirects
        $this->assertPublicPageLoads('/en/deck/view/' . DeckFixtures::SHARED_RUNNER_DECK_ID, null, '/en/deck/view/', 301);
    }

    public function testView(): void
    {
        $this->assertPublicPageLoads('/en/deck/view/' . DeckFixtures::SHARED_CORP_DECK_UUID, 'div.container.deck #btn-pnp', 'Print & Play');
    }

    public function testPrintAndPlay(): void
    {
        $this->assertPublicPageLoads('/en/print/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID, '#btn-print', 'Print');
    }
}
