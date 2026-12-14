<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
class FactionControllerTest extends SmokeTestCase
{
    #[DataProvider('mainFactionsProvider')]
    public function testFaction(string $factionCode, string $expectedName): void
    {
        $this->assertPublicPageLoads(
            '/en/faction/' . $factionCode,
            '.influence-' . $factionCode . ' > h1.icon-with-title',
            $expectedName
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mainFactionsProvider(): array
    {
        return [
            'anarch' => ['anarch', 'Anarch'],
            'criminal' => ['criminal', 'Criminal'],
            'shaper' => ['shaper', 'Shaper'],
            'haas-bioroid' => ['haas-bioroid', 'Haas-Bioroid'],
            'jinteki' => ['jinteki', 'Jinteki'],
            'nbn' => ['nbn', 'NBN'],
            'weyland-consortium' => ['weyland-consortium', 'Weyland Consortium'],
        ];
    }

    public function testMiniFactions(): void
    {
        $crawler = $this->assertPublicPageLoads(
            '/en/faction/mini-factions',
            '.influence-adam > h1.icon-with-title',
            'Adam'
        );
        $this->assertStringContainsString('Apex', $crawler->filter('.influence-apex > h1.icon-with-title')->text());
        $this->assertStringContainsString('Sunny Lebeau', $crawler->filter('.influence-sunny-lebeau > h1.icon-with-title')->text());
    }

    public function testUnknownFactionReturnsNotFound(): void
    {
        $this->assertPublicPageLoads('/en/faction/not-a-faction', null, null, 404);
    }
}
