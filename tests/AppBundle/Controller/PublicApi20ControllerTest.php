<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Cache\CacheItemPoolInterface;
use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\ReviewFixtures;
use Tests\AppBundle\DataFixtures\RulingFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class PublicApi20ControllerTest extends SmokeTestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        static::bootKernel();
        /** @var CacheItemPoolInterface $cache */
        $cache = static::getContainer()->get('cache.app');
        $cache->clear();
        static::ensureKernelShutdown();
    }

    #[DataProvider('collectionsProvider')]
    public function testCollections(string $url): void
    {
        $payload = $this->assertPublicApiResponse($url, true, null, 1);
        $this->assertArrayHasKey('code', $payload['data'][0]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function collectionsProvider(): array
    {
        return [
            'types' => ['/api/2.0/public/types'],
            'sides' => ['/api/2.0/public/sides'],
            'factions' => ['/api/2.0/public/factions'],
            'cycles' => ['/api/2.0/public/cycles'],
            'packs' => ['/api/2.0/public/packs'],
            'prebuilts' => ['/api/2.0/public/prebuilts'],
            'mwl' => ['/api/2.0/public/mwl'],
        ];
    }

    #[DataProvider('singleEntityProvider')]
    public function testSingleEntity(string $url, string $expectedCode): void
    {
        $payload = $this->assertPublicApiResponse($url, true, 1);
        $this->assertSame($expectedCode, $payload['data'][0]['code']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function singleEntityProvider(): array
    {
        return [
            'type' => ['/api/2.0/public/type/identity', 'identity'],
            'side' => ['/api/2.0/public/side/runner', 'runner'],
            'faction' => ['/api/2.0/public/faction/anarch', 'anarch'],
            'cycle' => ['/api/2.0/public/cycle/core', 'core'],
            'pack' => ['/api/2.0/public/pack/core', 'core'],
        ];
    }

    #[DataProvider('singleEntityNotFoundProvider')]
    public function testSingleEntityNotFound(string $url): void
    {
        $this->assertPublicApiResponse($url, false, 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function singleEntityNotFoundProvider(): array
    {
        return [
            'type' => ['/api/2.0/public/type/not-a-type'],
            'side' => ['/api/2.0/public/side/not-a-side'],
            'faction' => ['/api/2.0/public/faction/not-a-faction'],
            'cycle' => ['/api/2.0/public/cycle/not-a-cycle'],
            'pack' => ['/api/2.0/public/pack/notapack'],
        ];
    }

    public function testCards(): void
    {
        $payload = $this->assertPublicApiResponse('/api/2.0/public/cards', true, null, 1);
        $this->assertIsString($payload['imageUrlTemplate'] ?? null);
        $this->assertStringEndsWith('/large/{code}.jpg', $payload['imageUrlTemplate']);
    }

    public function testCard(): void
    {
        $payload = $this->assertPublicApiResponse('/api/2.0/public/card/01001', true, 1);
        $this->assertIsString($payload['imageUrlTemplate'] ?? null);
        $this->assertStringEndsWith('/large/{code}.jpg', $payload['imageUrlTemplate']);
        $this->assertSame('01001', $payload['data'][0]['code']);
    }

    public function testCardNotFound(): void
    {
        $this->assertPublicApiResponse('/api/2.0/public/card/99999', false, 0);
    }

    public function testDecklistById(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/decklist/' . DecklistFixtures::DECKLIST_1_ID,
            true,
            1
        );
        $this->assertSame(DecklistFixtures::DECKLIST_1_UUID, $payload['data'][0]['uuid']);
    }

    public function testDecklistByIdNotFound(): void
    {
        $this->assertPublicApiResponse('/api/2.0/public/decklist/999999', false, 0);
    }

    public function testDecklistByUuid(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            true,
            1
        );
        $this->assertSame(DecklistFixtures::DECKLIST_1_ID, $payload['data'][0]['id']);
    }

    public function testDecklistByUuidNotFound(): void
    {
        $this->assertPublicApiResponse(
            '/api/2.0/public/decklist/00000000-0000-4000-8000-000000000000',
            false,
            0
        );
    }

    public function testDecklistsByDate(): void
    {
        $this->assertPublicApiResponse(
            '/api/2.0/public/decklists/by_date/' . DecklistFixtures::DECKLIST_CREATION_DATE,
            true,
            2
        );
    }

    public function testDecklistsByDateEmpty(): void
    {
        $this->assertPublicApiResponse('/api/2.0/public/decklists/by_date/2012-01-01', true, 0);
    }

    public function testDecklistsByDateFuture(): void
    {
        $this->assertPublicApiFailure('/api/2.0/public/decklists/by_date/2099-01-01', 'Date is in the future');
    }

    public function testCommentsByDecklistId(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/decklist/' . DecklistFixtures::DECKLIST_1_ID . '/comments',
            true,
            1
        );
        $this->assertStringContainsString('Great fixture decklist!', $payload['data'][0]['text']);
    }

    public function testCommentsByDecklistIdNotFound(): void
    {
        $this->assertPublicApiFailure('/api/2.0/public/decklist/999999/comments', 'Decklist not found');
    }

    public function testCommentsByDecklistUuid(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/decklist/' . DecklistFixtures::DECKLIST_1_UUID . '/comments',
            true,
            1
        );
        $this->assertStringContainsString('Great fixture decklist!', $payload['data'][0]['text']);
    }

    public function testCommentsByDecklistUuidNotFound(): void
    {
        $this->assertPublicApiFailure(
            '/api/2.0/public/decklist/00000000-0000-4000-8000-000000000000/comments',
            'Decklist not found'
        );
    }

    public function testCommentsByDeletedDecklistId(): void
    {
        $this->assertPublicApiFailure(
            '/api/2.0/public/decklist/' . DecklistFixtures::DELETED_DECKLIST_ID . '/comments',
            'Decklist not found'
        );
    }

    public function testCommentsByDeletedDecklistUuid(): void
    {
        $this->assertPublicApiFailure(
            '/api/2.0/public/decklist/' . DecklistFixtures::DELETED_DECKLIST_UUID . '/comments',
            'Decklist not found'
        );
    }

    public function testDecklistsLegality(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/decklists/legality/by_date/' . DecklistFixtures::DECKLIST_CREATION_DATE,
            true,
            2
        );

        foreach ($payload['data'] as $entry) {
            $this->assertArrayHasKey('uuid', $entry);
            $this->assertIsArray($entry['legalities'] ?? null);
            $this->assertNotEmpty($entry['legalities']);
        }
    }

    public function testDecklistsLegalityEmpty(): void
    {
        $this->assertPublicApiResponse('/api/2.0/public/decklists/legality/by_date/2012-01-01', true, 0);
    }

    public function testDecklistsLegalityFuture(): void
    {
        $this->assertPublicApiFailure('/api/2.0/public/decklists/legality/by_date/2099-01-01', 'Date is in the future');
    }

    public function testDeckById(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/deck/' . DeckFixtures::SHARED_RUNNER_DECK_ID,
            true,
            1
        );
        $this->assertSame(DeckFixtures::SHARED_RUNNER_DECK_UUID, $payload['data'][0]['uuid']);
    }

    public function testDeckByIdPrivateRedirectsToLogin(): void
    {
        $this->assertPublicPageRedirects(
            '/api/2.0/public/deck/' . DeckFixtures::PRIVATE_RUNNER_DECK_ID,
            'http://localhost/login',
            302
        );
    }

    public function testDeckByIdNotFound(): void
    {
        $this->assertPublicPageLoads('/api/2.0/public/deck/999999', null, null, 404);
    }

    public function testDeckByUuid(): void
    {
        $payload = $this->assertPublicApiResponse(
            '/api/2.0/public/deck/' . DeckFixtures::SHARED_RUNNER_DECK_UUID,
            true,
            1
        );
        $this->assertSame(DeckFixtures::SHARED_RUNNER_DECK_ID, $payload['data'][0]['id']);
    }

    public function testDeckByUuidPrivateRedirectsToLogin(): void
    {
        $this->assertPublicPageRedirects(
            '/api/2.0/public/deck/' . DeckFixtures::PRIVATE_RUNNER_DECK_UUID,
            'http://localhost/login',
            302
        );
    }

    public function testDeckByUuidNotFound(): void
    {
        $this->assertPublicPageLoads(
            '/api/2.0/public/deck/00000000-0000-4000-8000-000000000000',
            null,
            null,
            404
        );
    }

    public function testReviews(): void
    {
        $payload = $this->assertPublicApiResponse('/api/2.0/public/reviews', true, null, 1);
        $review = $payload['data'][0];
        $this->assertSame(UserFixtures::USER_STWYDE, $review['user']);
        $this->assertSame(ReviewFixtures::REVIEW_TEXT, $review['ruling']);
        $this->assertIsArray($review['comments'] ?? null);
        $this->assertNotEmpty($review['comments']);
        $this->assertSame(UserFixtures::USER_PLURAL, $review['comments'][0]['user']);
        $this->assertSame(ReviewFixtures::REVIEW_COMMENT_TEXT, $review['comments'][0]['comment']);
    }

    public function testRulings(): void
    {
        $payload = $this->assertPublicApiResponse('/api/2.0/public/rulings', true, null, 1);
        $ruling = $payload['data'][0];
        $this->assertSame('Sure Gamble', $ruling['title']);
        $this->assertSame(RulingFixtures::RULING_TEXT, $ruling['ruling']);
        $this->assertTrue($ruling['nsg_rules_team_verified']);
    }

    public function testResponseCaching(): void
    {
        $cacheKeys = [
            'public-api-side-runner',
            'public-api-side-runner-date-update',
            'public-api-side-runner-count',
        ];

        $firstClient = static::createClient();
        /** @var CacheItemPoolInterface $cache */
        $cache = static::getContainer()->get('cache.app');
        $cache->deleteItems($cacheKeys);
        $this->assertFalse($cache->hasItem('public-api-side-runner'));

        $firstClient->request('GET', '/api/2.0/public/side/runner');
        $firstResponse = $firstClient->getResponse();
        $this->assertSame(200, $firstResponse->getStatusCode());
        $cacheControl = (string) $firstResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=', $cacheControl);
        $firstContent = (string) $firstResponse->getContent();

        static::ensureKernelShutdown();
        $secondClient = static::createClient();
        /** @var CacheItemPoolInterface $secondCache */
        $secondCache = static::getContainer()->get('cache.app');
        foreach ($cacheKeys as $key) {
            $this->assertTrue($secondCache->hasItem($key), sprintf('Expected cache key "%s" to be populated', $key));
        }

        $secondClient->request('GET', '/api/2.0/public/side/runner');
        $secondResponse = $secondClient->getResponse();
        $this->assertSame(200, $secondResponse->getStatusCode());
        $this->assertSame($firstContent, (string) $secondResponse->getContent());
    }

    #[DataProvider('conditionalNotModifiedProvider')]
    public function testConditionalNotModified(string $url): void
    {
        $this->assertPublicApiNotModified($url);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function conditionalNotModifiedProvider(): array
    {
        return [
            'cached endpoint' => ['/api/2.0/public/side/runner'],
            'uncached endpoint' => ['/api/2.0/public/decklists/by_date/' . DecklistFixtures::DECKLIST_CREATION_DATE],
            'legality SQL endpoint' => ['/api/2.0/public/decklists/legality/by_date/' . DecklistFixtures::DECKLIST_CREATION_DATE],
        ];
    }
}
