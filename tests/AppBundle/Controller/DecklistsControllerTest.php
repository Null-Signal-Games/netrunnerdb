<?php

namespace Tests\AppBundle\Controller;

use Tests\AppBundle\DataFixtures\DecklistFixtures;

class DecklistsControllerTest extends SmokeTestCase
{
    public function testList(): void
    {
        $this->assertPublicPageLoads(
            '/en/decklists',
            'head > title',
            'Popular Decklists');
    }

    public function testSearch(): void
    {
        $this->assertPublicPageLoads(
            '/en/decklists/search',
            'div.container.decklists h1',
            'Decklist Search');
    }

    public function testDiff(): void
    {
        $this->assertPublicPageLoads(
            '/en/decklists/diff/' . DecklistFixtures::DECKLIST_1_UUID . '/' . DecklistFixtures::DECKLIST_2_UUID,
            'div.container.decklist > h1',
            'Comparison of 2 decklists');
    }
}
