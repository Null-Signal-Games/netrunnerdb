<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Card;
use AppBundle\Entity\Review;
use AppBundle\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ReviewFixtures extends Fixture implements DependentFixtureInterface
{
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
        /** @var User $stwyde */
        $stwyde = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_STWYDE);
        $card = $manager->getRepository(Card::class)->findOneBy(['code' => '01050']);
        if (!$card instanceof Card) {
            throw new \RuntimeException('Required fixture card "01050" was not found. Did you run app:import:std?');
        }

        $review = new Review();
        $review->setCard($card);
        $review->setUser($stwyde);
        $review->setRawtext('Always include three copies.');
        $review->setText('<p>Always include three copies.</p>');
        $review->setNbvotes(2);

        $manager->persist($review);
        $manager->flush();
    }
}
