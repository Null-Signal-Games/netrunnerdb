<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use AppBundle\Entity\Card;
use AppBundle\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Tests\AppBundle\DataFixtures\UserFixtures;

class ReviewControllerTest extends SmokeTestCase
{
    public function testList(): void
    {
        $this->assertPublicPageLoads(
            '/en/reviews',
            'div.container.reviews .review-text',
            'Always include three copies.'
        );
    }

    public function testByAuthor(): void
    {
        $crawler = $this->assertPublicPageLoads(
            '/en/reviewsbyauthor/' . UserFixtures::ID_STWYDE,
            'head > title',
            'Card Reviews by ' . UserFixtures::USER_STWYDE
        );
        $this->assertStringContainsString(
            'Always include three copies.',
            $crawler->filter('div.container.reviews .review-text')->text()
        );
    }

    public function testByAuthorUnknownUserReturnsNotFound(): void
    {
        $this->assertPublicPageLoads('/en/reviewsbyauthor/999999', null, null, 404);
    }

    #[DataProvider('mutationsRequireLoginProvider')]
    public function testMutationsRequireLogin(string $url, string $method): void
    {
        $this->assertRequiresLogin($url, $method);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function mutationsRequireLoginProvider(): array
    {
        return [
            'post' => ['/review/post', 'POST'],
            'edit' => ['/review/edit', 'POST'],
            'like' => ['/review/like', 'POST'],
            'comment' => ['/review/comment', 'POST'],
            'remove' => ['/review/remove/1', 'GET'],
        ];
    }

    public function testPostReview(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $card = $entityManager->getRepository(Card::class)->findOneBy(['code' => '01001']);
        $this->assertInstanceOf(Card::class, $card);

        $client->request('POST', '/review/post', [
            'card_id' => $card->getId(),
            'review' => 'Classic Anarch ID.',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('true', (string) $response->getContent());
    }

    public function testPostReviewUnverifiedUserRejected(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_JOSIE);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $card = $entityManager->getRepository(Card::class)->findOneBy(['code' => '01001']);
        $this->assertInstanceOf(Card::class, $card);

        $client->request('POST', '/review/post', [
            'card_id' => $card->getId(),
            'review' => 'Unverified user review attempt.',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('at least one private decklist', (string) $response->getContent());
    }

    public function testEditReview(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_STWYDE);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('POST', '/review/edit', [
            'review_id' => $review->getId(),
            'review' => 'Updated review text.',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('true', (string) $response->getContent());
    }

    public function testEditOtherUsersReviewUnauthorized(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('POST', '/review/edit', [
            'review_id' => $review->getId(),
            'review' => 'Unauthorized edit.',
        ]);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testLikeReview(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('POST', '/review/like', [
            'id' => $review->getId(),
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('1', (string) $response->getContent());
    }

    public function testCommentOnReview(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('POST', '/review/comment', [
            'comment_review_id' => $review->getId(),
            'comment' => 'Great point!',
        ]);
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('true', (string) $response->getContent());
    }

    public function testRemoveReviewForbiddenForRegularUser(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('GET', '/review/remove/' . $review->getId());

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    public function testRemoveReviewAsSuperAdmin(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $review = $entityManager->getRepository(Review::class)->findOneBy([]);
        $this->assertInstanceOf(Review::class, $review);

        $client->request('GET', '/review/remove/' . $review->getId());
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Done', (string) $response->getContent());
    }
}
