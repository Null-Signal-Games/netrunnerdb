<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\Modflag;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ModflagFixtures extends Fixture
{
    public const MODFLAG_REASON = 'Test moderation flag reason';

    public function load(ObjectManager $manager): void
    {
        $modflag = new Modflag();
        $modflag->setReason(self::MODFLAG_REASON);

        $manager->persist($modflag);
        $manager->flush();
    }
}
