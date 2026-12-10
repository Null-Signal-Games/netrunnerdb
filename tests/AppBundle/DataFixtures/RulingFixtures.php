<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Card;
use AppBundle\Entity\Ruling;
use AppBundle\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class RulingFixtures extends Fixture implements DependentFixtureInterface
{
    public const RULING_CARD_CODE = '01050';
    public const RULING_TEXT = 'You must have at least 5 credits to play Sure Gamble.';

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
        /** @var User $plural */
        $plural = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_PLURAL, User::class);
        $card = $manager->getRepository(Card::class)->findOneBy(['code' => self::RULING_CARD_CODE]);
        if (!$card instanceof Card) {
            throw new \RuntimeException(sprintf('Required fixture card "%s" was not found. Did you run app:import:std?', self::RULING_CARD_CODE));
        }

        $ruling = new Ruling();
        $ruling->setCard($card);
        $ruling->setUser($plural);
        $ruling->setRawtext(self::RULING_TEXT);
        $ruling->setText('<p>' . self::RULING_TEXT . '</p>');
        $ruling->setNsgRulesTeamVerified(true);

        $manager->persist($ruling);
        $manager->flush();
    }
}
