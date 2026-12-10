<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class DecklistsControllerTest extends SmokeTestCase
{
    #[DataProvider('listTypesProvider')]
    public function testList(string $url, string $expectedTitle): void
    {
        $this->assertPublicPageLoads($url, 'head > title', $expectedTitle);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function listTypesProvider(): array
    {
        return [
            'default (popular)' => ['/en/decklists', 'Popular Decklists'],
            'popular' => ['/en/decklists/popular', 'Popular Decklists'],
            'recent' => ['/en/decklists/recent', 'Recent Decklists'],
            'dotw' => ['/en/decklists/dotw', 'Decklist of the week'],
            'halloffame' => ['/en/decklists/halloffame', 'Hall of Fame'],
            'hottopics' => ['/en/decklists/hottopics', 'Hot Topics'],
            'tournament' => ['/en/decklists/tournament', 'Tournaments'],
            'find' => ['/en/decklists/find', 'Decklist search results'],
            'favorites (anonymous)' => ['/en/decklists/favorites', 'Favorite Decklists'],
            'mine (anonymous)' => ['/en/decklists/mine', 'My Decklists'],
        ];
    }

    #[DataProvider('authenticatedListTypesProvider')]
    public function testAuthenticatedListTypes(string $url, string $expectedTitle): void
    {
        $this->assertAuthenticatedPageLoads($url, UserFixtures::USER_PLURAL, 'head > title', $expectedTitle);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function authenticatedListTypesProvider(): array
    {
        return [
            'favorites (authenticated)' => ['/en/decklists/favorites', 'Favorite Decklists'],
            'mine (authenticated)' => ['/en/decklists/mine', 'My Decklists'],
        ];
    }

    public function testMineListsOwnDecklist(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/decklists/mine',
            UserFixtures::USER_PLURAL,
            'body',
            'Fixture Noise Decklist'
        );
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
