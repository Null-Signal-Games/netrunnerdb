<?php

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use AppBundle\Entity\Card;
use AppBundle\Entity\Ruling;
use Doctrine\ORM\EntityManagerInterface;
use Tests\AppBundle\DataFixtures\RulingFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class RulingControllerTest extends SmokeTestCase
{
    public function testList(): void
    {
        $this->assertPublicPageLoads('/en/rulings', 'div.container.rulings > h1', 'Rulings');
    }

    #[DataProvider('mutationsProvider')]
    public function testMutationsRequireLogin(string $url): void
    {
        $this->assertRequiresLogin($url, 'POST');
    }

    #[DataProvider('mutationsProvider')]
    public function testMutationsForbiddenForRegularUser(string $url): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_SPIDERBRO);
        $client->request('POST', $url);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mutationsProvider(): array
    {
        return [
            'post' => ['/ruling/post'],
            'edit' => ['/ruling/edit'],
            'delete' => ['/ruling/delete'],
        ];
    }

    public function testPostRuling(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $card = $entityManager->getRepository(Card::class)->findOneBy(['code' => RulingFixtures::RULING_CARD_CODE]);
        $this->assertInstanceOf(Card::class, $card);

        $client->request('POST', '/ruling/post', [
            'card_id' => $card->getId(),
            'text' => 'New test ruling.',
            'nsg_rules_team_verified' => 'true',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/card/' . RulingFixtures::RULING_CARD_CODE, $response->headers->get('Location'));
    }

    public function testEditRuling(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $ruling = $entityManager->getRepository(Ruling::class)->findOneBy([]);
        $this->assertInstanceOf(Ruling::class, $ruling);

        $client->request('POST', '/ruling/edit', [
            'ruling_id' => $ruling->getId(),
            'text' => 'Edited ruling text.',
            'nsg_rules_team_verified' => 'false',
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/card/' . RulingFixtures::RULING_CARD_CODE, $response->headers->get('Location'));
    }

    public function testDeleteRuling(): void
    {
        $client = $this->createAuthenticatedClient(UserFixtures::USER_PLURAL);
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');
        $ruling = $entityManager->getRepository(Ruling::class)->findOneBy([]);
        $this->assertInstanceOf(Ruling::class, $ruling);

        $client->request('POST', '/ruling/delete', [
            'ruling_id' => $ruling->getId(),
        ]);
        $response = $client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/en/card/' . RulingFixtures::RULING_CARD_CODE, $response->headers->get('Location'));
    }
}
