<?php

namespace Tests\AppBundle\Controller;

class ToolsControllerTest extends SmokeTestCase
{
    public function testDemo(): void
    {
        $this->assertPublicPageLoads('/tools/demo', 'body > h1', 'NetrunnerDB Integration');
    }

    public function testExtDecklist(): void
    {
        $this->assertPublicPageLoads('/demo/ext-decklist', 'body > h1', 'Decklist Embedding');
    }
}
