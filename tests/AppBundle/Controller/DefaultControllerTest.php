<?php

namespace Tests\AppBundle\Controller;

class DefaultControllerTest extends SmokeTestCase
{
    public function testIndex(): void
    {
        $this->assertPublicPageLoads('/', '#index_page h3', 'Last 10 decklists');
    }

    public function testAbout(): void
    {
        $this->assertPublicPageLoads('/en/about', 'div.container > h1', 'About');
    }

    public function testSearchSyntax(): void
    {
        $this->assertPublicPageLoads('/en/syntax', 'div.container > h1', 'NetrunnerDB Search Syntax');
    }
    
    public function testNewSearchSyntax(): void
    {
        $this->assertPublicPageLoads('/en/syntax_new', 'div.container > h1', 'New Search');
    }
}
