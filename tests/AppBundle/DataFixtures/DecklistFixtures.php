<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Card;
use AppBundle\Entity\Comment;
use AppBundle\Entity\Deck;
use AppBundle\Entity\Decklist;
use AppBundle\Entity\Decklistslot;
use AppBundle\Entity\Legality;
use AppBundle\Entity\Mwl;
use AppBundle\Entity\User;
use AppBundle\Service\Judge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;

class DecklistFixtures extends Fixture implements DependentFixtureInterface
{
    use AssignedIdTrait;

    public const DECKLIST_1_ID = 1;
    public const DECKLIST_2_ID = 2;
    public const DELETED_DECKLIST_ID = 3;

    public const DECKLIST_1_UUID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    public const DECKLIST_2_UUID = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    public const DELETED_DECKLIST_UUID = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
    public const DECKLIST_CREATION_DATE = '2025-01-15';

    private Judge $judge;

    public function __construct(Judge $judge)
    {
        $this->judge = $judge;
    }

    /**
     * @return list<class-string<Fixture>>
     */
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
            DeckFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var User $plural */
        $plural = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_PLURAL, User::class);
        /** @var User $spiderbro */
        $spiderbro = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_SPIDERBRO, User::class);
        /** @var User $josie */
        $josie = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_JOSIE, User::class);
        /** @var Deck $parentDeck */
        $parentDeck = $this->getReference(DeckFixtures::REF_SHARED_RUNNER_DECK, Deck::class);

        $this->withAssignedIds($manager, Decklist::class, function (ClassMetadata $metadata) use ($manager, $plural, $spiderbro, $josie, $parentDeck): void {
            $decklist1 = $this->createDecklist(
                $manager,
                self::DECKLIST_1_UUID,
                $plural,
                'Fixture Noise Decklist',
                'fixture-noise-decklist',
                'Sample published decklist for tests.',
                '01001',
                ['01001' => 1, '01002' => 3, '01050' => 3],
                1,
                1,
                1,
                $parentDeck
            );
            $metadata->setIdentifierValues($decklist1, ['id' => self::DECKLIST_1_ID]);

            $decklist2 = $this->createDecklist(
                $manager,
                self::DECKLIST_2_UUID,
                $spiderbro,
                'Fixture Noise Variant',
                'fixture-noise-variant',
                'Second published decklist for diff tests.',
                '01001',
                ['01001' => 1, '01050' => 3, '01007' => 3],
                0,
                0,
                0,
                null
            );
            $metadata->setIdentifierValues($decklist2, ['id' => self::DECKLIST_2_ID]);

            $deletedDecklist = $this->createDecklist(
                $manager,
                self::DELETED_DECKLIST_UUID,
                $spiderbro,
                'Fixture Deleted Decklist',
                'fixture-deleted-decklist',
                'Deleted decklist for moderation tests.',
                '01001',
                ['01001' => 1, '01050' => 3],
                0,
                0,
                0,
                null,
                Decklist::MODERATION_DELETED,
                '2025-01-14'
            );
            $metadata->setIdentifierValues($deletedDecklist, ['id' => self::DELETED_DECKLIST_ID]);

            $comment = new Comment();
            $comment->setDecklist($decklist1);
            $comment->setAuthor($josie);
            $comment->setText('<p>Great fixture decklist!</p>');
            $comment->setHidden(false);

            $manager->persist($decklist1);
            $manager->persist($decklist2);
            $manager->persist($deletedDecklist);
            $manager->persist($comment);

            $mwls = $manager->getRepository(Mwl::class)->findAll();
            foreach ([$decklist1, $decklist2] as $decklist) {
                foreach ($mwls as $mwl) {
                    $legality = new Legality();
                    $legality->setDecklist($decklist);
                    $legality->setMwl($mwl);
                    $this->judge->computeLegality($legality);
                    $manager->persist($legality);
                }
            }

            $manager->flush();
        });
    }

    /**
     * @param array<string, int> $slots
     */
    private function createDecklist(
        ObjectManager $manager,
        string $uuid,
        User $user,
        string $name,
        string $prettyname,
        string $rawDescription,
        string $identityCode,
        array $slots,
        int $nbVotes,
        int $nbFavorites,
        int $nbComments,
        ?Deck $parent,
        int $moderationStatus = Decklist::MODERATION_PUBLISHED,
        string $creationDate = self::DECKLIST_CREATION_DATE
    ): Decklist {
        $identity = $this->findCard($manager, $identityCode);

        $decklist = new Decklist();
        $decklist->setUuid($uuid);
        $decklist->setUser($user);
        $decklist->setName($name);
        $decklist->setPrettyname($prettyname);
        $decklist->setRawdescription($rawDescription);
        $decklist->setDescription('<p>' . $rawDescription . '</p>');
        $decklist->setIdentity($identity);
        $decklist->setSide($identity->getSide());
        $decklist->setFaction($identity->getFaction());
        $decklist->setLastPack($identity->getPack());
        $decklist->setSignature(md5((string) json_encode($slots)));
        $decklist->setNbvotes($nbVotes);
        $decklist->setNbfavorites($nbFavorites);
        $decklist->setNbcomments($nbComments);
        $decklist->setDotw(0);
        $decklist->setModerationStatus($moderationStatus);
        $decklist->setIsLegal(true);
        $decklist->setDateCreation(new \DateTime($creationDate . ' 12:00:00'));
        $decklist->setParent($parent);

        foreach ($slots as $cardCode => $qty) {
            $slot = new Decklistslot();
            $slot->setDecklist($decklist);
            $slot->setCard($this->findCard($manager, (string) $cardCode));
            $slot->setQuantity($qty);
            $decklist->addSlot($slot);
        }

        return $decklist;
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
