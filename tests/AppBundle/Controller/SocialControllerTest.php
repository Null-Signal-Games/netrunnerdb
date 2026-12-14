<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use AppBundle\Entity\Comment;
use AppBundle\Entity\Modflag;
use Doctrine\ORM\EntityManagerInterface;
use Tests\AppBundle\DataFixtures\DeckFixtures;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class SocialControllerTest extends SmokeTestCase
{
    public function testLegacyView(): void
    {
        $this->assertPublicPageRedirects(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_ID,
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            301
        );
    }

    public function testView(): void
    {
        $this->assertPublicPageLoads(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            'div.container.decklist h1.decklist-name',
            'Fixture Noise Decklist'
        );
    }

    public function testTextExport(): void
    {
        $this->assertPublicPageLoads(
            '/decklist/export/text/' . DecklistFixtures::DECKLIST_1_UUID,
            null,
            'influence spent'
        );
    }

    public function testOctgnExport(): void
    {
        $this->assertPublicPageLoads(
            '/decklist/export/octgn/' . DecklistFixtures::DECKLIST_1_UUID,
            null,
            '<section name="Identity">'
        );
    }

    public function testProfileByUsernameRedirects(): void
    {
        $this->assertPublicPageRedirects(
            '/profile/' . UserFixtures::USER_PLURAL,
            '/en/profile/' . UserFixtures::ID_PLURAL . '/' . UserFixtures::USER_PLURAL
        );
    }

    public function testProfile(): void
    {
        $this->assertPublicPageLoads(
            '/en/profile/' . UserFixtures::ID_PLURAL . '/' . UserFixtures::USER_PLURAL,
            'div.container .jumbotron h1',
            UserFixtures::USER_PLURAL
        );
    }

    public function testComments(): void
    {
        $crawler = $this->assertPublicPageLoads('/en/deckcomments', 'div.container h3', 'Decklist comments:');
        $this->assertStringContainsString('Great fixture decklist!', $crawler->filter('div.container table')->text());
    }

    public function testDonators(): void
    {
        $crawler = $this->assertPublicPageLoads('/en/donators', 'div.container.decklists h1', 'The Gracious Donators');
        $this->assertStringContainsString(UserFixtures::USER_PLURAL, $crawler->filter('div.container.decklists ul')->text());
    }

    public function testPrintAndPlayEmpty(): void
    {
        $this->assertPublicPageLoads('/en/print/', '#btn-print', 'Print');
    }

    public function testPrintAndPlayDecklist(): void
    {
        $this->assertPublicPageLoads(
            '/en/print/decklist/' . DecklistFixtures::DECKLIST_1_UUID,
            '#pnp-text-area',
            'Noise: Hacker Extraordinaire'
        );
    }

    public function testUserCommentsRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/user/comments');
    }

    public function testUserComments(): void
    {
        $crawler = $this->assertAuthenticatedPageLoads(
            '/en/user/comments',
            UserFixtures::USER_JOSIE,
            'div.container h3',
            'Published comments:'
        );
        $this->assertStringContainsString('Great fixture decklist!', $crawler->filter('body')->text());
    }

    public function testActivityRequiresLogin(): void
    {
        $this->assertRequiresLogin('/en/activity');
    }

    public function testActivity(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/en/activity',
            UserFixtures::USER_PLURAL,
            'div.container h1',
            'Latest activity'
        );
    }

    public function testCanPublishRequiresLogin(): void
    {
        $this->assertRequiresLogin('/deck/can_publish/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
    }

    public function testCanPublishOwnDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/deck/can_publish/' . DeckFixtures::SHARED_RUNNER_DECK_UUID);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertArrayHasKey('allowed', $payload);
        $this->assertArrayHasKey('message', $payload);
    }

    public function testCanPublishOtherUsersDeckForbidden(): void
    {
        $this->assertAuthenticatedPageLoads(
            '/deck/can_publish/' . DeckFixtures::SHARED_CORP_DECK_UUID,
            UserFixtures::USER_PLURAL,
            null,
            null,
            403
        );
    }

    #[DataProvider('mutatingRoutesRequireLoginProvider')]
    public function testMutatingRoutesRequireLogin(string $url, string $method): void
    {
        $this->assertRequiresLogin($url, $method);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mutatingRoutesRequireLoginProvider(): array
    {
        return [
            'follow' => ['/user/follow/' . UserFixtures::ID_SPIDERBRO, 'GET'],
            'unfollow' => ['/user/unfollow/' . UserFixtures::ID_SPIDERBRO, 'GET'],
            'favorite' => ['/user/favorite', 'POST'],
            'like' => ['/user/like', 'POST'],
            'comment' => ['/user/comment', 'POST'],
            'publish' => ['/en/deck/publish', 'POST'],
            'edit' => ['/decklist/edit/' . DecklistFixtures::DECKLIST_1_UUID, 'POST'],
            'delete' => ['/decklist/delete/' . DecklistFixtures::DECKLIST_2_UUID, 'POST'],
            'moderate' => ['/decklist/moderate/' . DecklistFixtures::DECKLIST_1_UUID . '/2', 'POST'],
        ];
    }

    public function testFollowAndUnfollow(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);

        $client->request('GET', '/user/follow/' . UserFixtures::ID_SPIDERBRO);
        $followResponse = $client->getResponse();
        $this->assertSame(302, $followResponse->getStatusCode());
        $this->assertSame(
            sprintf('/en/profile/%d/%s', UserFixtures::ID_SPIDERBRO, UserFixtures::USER_SPIDERBRO),
            $followResponse->headers->get('Location')
        );

        $client->request('GET', '/user/unfollow/' . UserFixtures::ID_SPIDERBRO);
        $unfollowResponse = $client->getResponse();
        $this->assertSame(302, $unfollowResponse->getStatusCode());
        $this->assertSame(
            sprintf('/en/profile/%d/%s', UserFixtures::ID_SPIDERBRO, UserFixtures::USER_SPIDERBRO),
            $unfollowResponse->headers->get('Location')
        );
    }

    public function testFavoriteDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/user/favorite', [
            'uuid' => DecklistFixtures::DECKLIST_1_UUID,
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('1', (string) $response->getContent());
    }

    public function testLikeDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/user/like', [
            'uuid' => DecklistFixtures::DECKLIST_1_UUID,
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('1', (string) $response->getContent());
    }

    public function testCommentOnDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/user/comment', [
            'uuid' => DecklistFixtures::DECKLIST_1_UUID,
            'comment' => 'Nice Anarch build!',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID . '/fixture-noise-decklist',
            $response->headers->get('Location')
        );
    }

    public function testHideCommentRequiresLogin(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $comment = $entityManager->getRepository(Comment::class)->findOneBy([]);
        $this->assertInstanceOf(Comment::class, $comment);

        $this->assertRequiresLogin(sprintf('/user/hidecomment/%d/1', $comment->getId()), 'POST');
    }

    public function testHideCommentAsAuthorOrModerator(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $comment = $entityManager->getRepository(Comment::class)->findOneBy([]);
        $this->assertInstanceOf(Comment::class, $comment);

        $client->request('POST', sprintf('/user/hidecomment/%d/1', $comment->getId()));
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('true', (string) $response->getContent());
    }

    public function testHideCommentForbiddenForOtherUser(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $comment = $entityManager->getRepository(Comment::class)->findOneBy([]);
        $this->assertInstanceOf(Comment::class, $comment);

        $client->request('POST', sprintf('/user/hidecomment/%d/1', $comment->getId()));

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testPublishLegalDeck(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/publish', [
            'deck_uuid' => DeckFixtures::LEGAL_RUNNER_DECK_UUID,
            'name' => 'Published Legal Noise',
            'description' => 'Published via smoke test.',
            'tournament' => '',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringStartsWith('/en/decklist/', (string) $response->headers->get('Location'));
    }

    public function testPublishIllegalDeckForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/en/deck/publish', [
            'deck_uuid' => DeckFixtures::SHARED_RUNNER_DECK_UUID,
            'name' => 'Illegal',
            'description' => '',
        ]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testEditOwnDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/decklist/edit/' . DecklistFixtures::DECKLIST_1_UUID, [
            'name' => 'Edited Noise Decklist',
            'description' => 'Updated notes.',
            'tournament' => '',
            'derived' => '',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(
            '/en/decklist/' . DecklistFixtures::DECKLIST_1_UUID . '/edited-noise-decklist',
            $response->headers->get('Location')
        );
    }

    public function testEditOtherUsersDecklistForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/decklist/edit/' . DecklistFixtures::DECKLIST_1_UUID, [
            'name' => 'Unauthorized edit',
            'description' => '',
            'tournament' => '',
            'derived' => '',
        ]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testDeleteOwnUnusedDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/decklist/delete/' . DecklistFixtures::DECKLIST_2_UUID);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/decklists/mine', $response->headers->get('Location'));
    }

    public function testDeleteDecklistWithActivityForbidden(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('POST', '/decklist/delete/' . DecklistFixtures::DECKLIST_1_UUID);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testModerateDecklistAsModerator(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $modflag = $entityManager->getRepository(Modflag::class)->findOneBy([]);
        $this->assertInstanceOf(Modflag::class, $modflag);

        $client->request(
            'POST',
            sprintf('/decklist/moderate/%s/2/%d', DecklistFixtures::DECKLIST_2_UUID, $modflag->getId())
        );
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"success":true}', (string) $response->getContent());
    }

    public function testModerateDecklistForbiddenForRegularUser(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', '/decklist/moderate/' . DecklistFixtures::DECKLIST_2_UUID . '/2');

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }
}
