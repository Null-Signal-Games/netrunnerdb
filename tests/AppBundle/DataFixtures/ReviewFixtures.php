<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Card;
use AppBundle\Entity\Review;
use AppBundle\Entity\Reviewcomment;
use AppBundle\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ReviewFixtures extends Fixture implements DependentFixtureInterface
{
    public const REVIEW_TEXT = 'Always include three copies.';
    public const REVIEW_COMMENT_TEXT = 'Agreed, economy staple.';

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
        $stwyde = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_STWYDE, User::class);
        /** @var User $plural */
        $plural = $this->getReference(UserFixtures::REFERENCE_PREFIX . UserFixtures::USER_PLURAL, User::class);
        $card = $manager->getRepository(Card::class)->findOneBy(['code' => '01050']);
        if (!$card instanceof Card) {
            throw new \RuntimeException('Required fixture card "01050" was not found. Did you run app:import:std?');
        }

        $review = new Review();
        $review->setCard($card);
        $review->setUser($stwyde);
        $review->setRawtext(self::REVIEW_TEXT);
        $review->setText('<p>' . self::REVIEW_TEXT . '</p>');
        $review->setNbvotes(2);

        $comment = new Reviewcomment();
        $comment->setReview($review);
        $comment->setAuthor($plural);
        $comment->setText(self::REVIEW_COMMENT_TEXT);

        $manager->persist($review);
        $manager->persist($comment);
        $manager->flush();
    }
}
