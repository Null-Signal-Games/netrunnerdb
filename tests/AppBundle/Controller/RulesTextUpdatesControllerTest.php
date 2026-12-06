<?php

namespace Tests\AppBundle\Controller;

class RulesTextUpdatesControllerTest extends SmokeTestCase
{
    public function testGet(): void
    {
        $this->assertPublicPageLoads('/en/rules_text_updates', 'div.container > h1', 'Rules Text Updates');
    }
}
