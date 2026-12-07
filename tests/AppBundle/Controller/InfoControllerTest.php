<?php

namespace Tests\AppBundle\Controller;

use AppBundle\Entity\Card;
use Doctrine\ORM\EntityManagerInterface;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\ReviewFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class InfoControllerTest extends SmokeTestCase
{
    public function testGetUnauthenticated(): void
    {
        $this->assertPublicPageLoads('/info', null, '{"is_authenticated":false}');
    }

    public function testGetAuthenticated(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', '/info');
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['is_authenticated'] ?? null);
        $this->assertSame(UserFixtures::ID_PLURAL, $payload['id'] ?? null);
        $this->assertSame(UserFixtures::USER_PLURAL, $payload['name'] ?? null);
    }

    public function testGetAuthenticatedWithDecklist(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        $client->request('GET', sprintf('/info?decklist_id=%d', DecklistFixtures::DECKLIST_1_ID));
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['is_authenticated'] ?? null);
        $this->assertTrue($payload['is_author'] ?? null);
        $this->assertFalse($payload['is_favorite'] ?? null);
    }

    public function testGetAuthenticatedWithCard(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_STWYDE);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $card = $entityManager->getRepository(Card::class)->findOneBy(['code' => '01050']);
        $this->assertInstanceOf(Card::class, $card);

        $client->request('GET', sprintf('/info?card_id=%d', $card->getId()));
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertTrue($payload['is_authenticated'] ?? null);
        $this->assertIsInt($payload['review_id'] ?? null);
        $this->assertSame(ReviewFixtures::REVIEW_TEXT, $payload['review_text'] ?? null);
    }
}
