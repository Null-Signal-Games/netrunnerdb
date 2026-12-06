<?php

namespace Tests\AppBundle\Controller;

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
}
