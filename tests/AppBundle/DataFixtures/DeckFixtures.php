<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Card;
use AppBundle\Entity\Deck;
use AppBundle\Entity\Deckchange;
use AppBundle\Entity\Deckslot;
use AppBundle\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;

class DeckFixtures extends Fixture implements DependentFixtureInterface
{
    use AssignedIdTrait;

    public const SHARED_RUNNER_DECK_ID = 1;
    public const SHARED_CORP_DECK_ID = 2;
    public const PRIVATE_RUNNER_DECK_ID = 3;
    public const SHARED_PLURAL_CORP_DECK_ID = 4;
    public const LEGAL_RUNNER_DECK_ID = 5;

    public const SHARED_RUNNER_DECK_UUID = '11111111-1111-4111-8111-111111111111';
    public const SHARED_CORP_DECK_UUID = '22222222-2222-4222-8222-222222222222';
    public const PRIVATE_RUNNER_DECK_UUID = '33333333-3333-4333-8333-333333333333';
    public const SHARED_PLURAL_CORP_DECK_UUID = '44444444-4444-4444-8444-444444444444';
    public const LEGAL_RUNNER_DECK_UUID = '55555555-5555-4555-8555-555555555555';
    public const REF_SHARED_RUNNER_DECK = 'deck-shared-runner';
    public const REF_SHARED_CORP_DECK = 'deck-shared-corp';

    /**
     * @return list<class-string<Fixture>>
     */
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $definitions = [
            [
                'id' => self::SHARED_RUNNER_DECK_ID,
                'uuid' => self::SHARED_RUNNER_DECK_UUID,
                'reference' => self::REF_SHARED_RUNNER_DECK,
                'user' => UserFixtures::USER_PLURAL,
                'name' => 'Plural Shared Noise Deck',
                'identity' => '01001',
                'slots' => ['01001' => 1, '01002' => 3, '01050' => 3],
                'deckSize' => 6,
                'influenceSpent' => 0,
                'agendaPoints' => null,
                'tags' => 'anarch',
                'description' => 'Shared runner deck for smoke tests.',
            ],
            [
                'id' => self::SHARED_CORP_DECK_ID,
                'uuid' => self::SHARED_CORP_DECK_UUID,
                'reference' => self::REF_SHARED_CORP_DECK,
                'user' => UserFixtures::USER_SPIDERBRO,
                'name' => 'Spiderbro Shared HB Deck',
                'identity' => '01054',
                'slots' => ['01054' => 1, '01055' => 3, '01110' => 3],
                'deckSize' => 6,
                'influenceSpent' => 0,
                'agendaPoints' => 6,
                'tags' => 'haas-bioroid',
                'description' => 'Shared corp deck for smoke tests.',
            ],
            [
                'id' => self::PRIVATE_RUNNER_DECK_ID,
                'uuid' => self::PRIVATE_RUNNER_DECK_UUID,
                'reference' => null,
                'user' => UserFixtures::USER_EVIE,
                'name' => 'Evie Private Runner Deck',
                'identity' => '01001',
                'slots' => ['01001' => 1, '01050' => 3],
                'deckSize' => 3,
                'influenceSpent' => 0,
                'agendaPoints' => null,
                'tags' => 'anarch',
                'description' => 'Private deck owned by a user with shareDecks=false.',
            ],
            [
                'id' => self::SHARED_PLURAL_CORP_DECK_ID,
                'uuid' => self::SHARED_PLURAL_CORP_DECK_UUID,
                'reference' => null,
                'user' => UserFixtures::USER_PLURAL,
                'name' => 'Plural Shared HB Deck',
                'identity' => '01054',
                'slots' => ['01054' => 1, '01055' => 3, '01110' => 3],
                'deckSize' => 6,
                'influenceSpent' => 0,
                'agendaPoints' => 6,
                'tags' => 'haas-bioroid',
                'description' => 'Shared corp deck owned by plural for tournament export tests.',
            ],
            [
                'id' => self::LEGAL_RUNNER_DECK_ID,
                'uuid' => self::LEGAL_RUNNER_DECK_UUID,
                'reference' => null,
                'user' => UserFixtures::USER_PLURAL,
                'name' => 'Plural Legal Noise Deck',
                'identity' => '01001',
                'slots' => [
                    '01001' => 1,
                    '01002' => 3,
                    '01003' => 3,
                    '01004' => 3,
                    '01005' => 3,
                    '01006' => 3,
                    '01007' => 3,
                    '01008' => 3,
                    '01009' => 3,
                    '01010' => 3,
                    '01011' => 3,
                    '01012' => 3,
                    '01013' => 3,
                    '01014' => 3,
                    '01015' => 3,
                    '01016' => 3,
                ],
                'deckSize' => 45,
                'influenceSpent' => 0,
                'agendaPoints' => null,
                'tags' => 'anarch',
                'description' => 'Legal 45-card runner deck owned by plural for publish tests.',
            ],
        ];

        $this->withAssignedIds($manager, Deck::class, function (ClassMetadata $metadata) use ($manager, $definitions): void {
            foreach ($definitions as $def) {
                /** @var User $owner */
                $owner = $this->getReference(UserFixtures::REFERENCE_PREFIX . $def['user'], User::class);
                $identity = $this->findCard($manager, $def['identity']);

                $deck = new Deck();
                $metadata->setIdentifierValues($deck, ['id' => $def['id']]);
                $deck->setUuid($def['uuid']);
                $deck->setUser($owner);
                $deck->setName($def['name']);
                $deck->setIdentity($identity);
                $deck->setSide($identity->getSide());
                $deck->setLastPack($identity->getPack());
                $deck->setDeckSize($def['deckSize']);
                $deck->setInfluenceSpent($def['influenceSpent']);
                if ($def['agendaPoints'] !== null) {
                    $deck->setAgendaPoints($def['agendaPoints']);
                }
                $deck->setTags($def['tags']);
                $deck->setDescription($def['description']);

                foreach ($def['slots'] as $cardCode => $qty) {
                    $slot = new Deckslot();
                    $slot->setDeck($deck);
                    $slot->setCard($this->findCard($manager, (string) $cardCode));
                    $slot->setQuantity($qty);
                    $deck->addSlot($slot);
                }

                $manager->persist($deck);

                if ($def['id'] === self::SHARED_RUNNER_DECK_ID) {
                    $change = new Deckchange();
                    $change->setDeck($deck);
                    $change->setVariation('[{"01050":1},{}]');
                    $change->setSaved(true);
                    $manager->persist($change);
                }

                if ($def['reference'] !== null) {
                    $this->addReference($def['reference'], $deck);
                }
            }

            $manager->flush();
        });
    }

    private function findCard(ObjectManager $manager, string $code): Card
    {
        $card = $manager->getRepository(Card::class)->findOneBy(['code' => $code]);
        if (!$card instanceof Card) {
            throw new \RuntimeException(sprintf('Required fixture card "%s" was not found. Did you run app:import:std?', $code));
        }

        return $card;
    }
}
