<?php

namespace Tests\AppBundle\Service;

use AppBundle\Entity\Card;
use AppBundle\Entity\Decklist;
use AppBundle\Entity\Decklistslot;
use AppBundle\Entity\Faction;
use AppBundle\Entity\Legality;
use AppBundle\Entity\Mwl;
use AppBundle\Entity\Pack;
use AppBundle\Entity\Side;
use AppBundle\Entity\Type;
use AppBundle\Service\Judge;
use PHPUnit\Framework\TestCase;

class JudgeTest extends TestCase
{
    private function makeCard(string $code, string $typeName, int $deckLimit): Card
    {
        $side = new Side();
        $side->setCode('runner');
        $side->setName('Runner');

        $type = new Type();
        $type->setCode(strtolower($typeName));
        $type->setName($typeName);

        $faction = new Faction();
        $faction->setCode('shaper');
        $faction->setName('Shaper');

        $pack = new Pack();
        $pack->setCode('core');
        $pack->setName('Core Set');

        $card = new Card();
        $card->setCode($code);
        $card->setType($type);
        $card->setSide($side);
        $card->setFaction($faction);
        $card->setPack($pack);
        $card->setDeckLimit($deckLimit);
        $card->setFactionCost(0);
        $card->setMinimumDeckSize(2);
        $card->setInfluenceLimit(15);

        return $card;
    }

    private function makeSlot(Card $card, int $quantity): Decklistslot
    {
        $slot = new Decklistslot();
        $slot->setCard($card);
        $slot->setQuantity($quantity);

        return $slot;
    }

    private function makeLegality(Card $identity, Card $event, array $mwlCards): Legality
    {
        $decklist = new Decklist();
        $decklist->addSlot($this->makeSlot($identity, 1));
        $decklist->addSlot($this->makeSlot($event, 2));

        $mwl = new Mwl();
        $mwl->setCards($mwlCards);

        $legality = new Legality();
        $legality->setDecklist($decklist);
        $legality->setMwl($mwl);

        return $legality;
    }

    public function testDeckWithAnUnrestrictedIdentityHasNoProblem(): void
    {
        $identity = $this->makeCard('10001', 'Identity', 1);
        $event = $this->makeCard('10002', 'Event', 3);

        $analyse = (new Judge())->analyse([$this->makeSlot($identity, 1), $this->makeSlot($event, 2)]);

        $this->assertArrayNotHasKey('problem', $analyse);
        $this->assertSame(2, $analyse['deckSize']);
    }

    public function testDeckWithABannedIdentityHasTooManyCopies(): void
    {
        $identity = $this->makeCard('10001', 'Identity', 0);
        $event = $this->makeCard('10002', 'Event', 3);

        $analyse = (new Judge())->analyse([$this->makeSlot($identity, 1), $this->makeSlot($event, 2)]);

        $this->assertSame('copies', $analyse['problem']);
    }

    public function testBannedIdentityMakesTheDecklistIllegalUnderTheMwl(): void
    {
        $identity = $this->makeCard('10001', 'Identity', 1);
        $event = $this->makeCard('10002', 'Event', 3);
        $legality = $this->makeLegality($identity, $event, ['10001' => ['deck_limit' => 0]]);

        $this->assertFalse((new Judge())->computeLegality($legality));
        $this->assertFalse($legality->getIsLegal());
    }

    public function testIdentityOutsideTheMwlStaysLegal(): void
    {
        $identity = $this->makeCard('10001', 'Identity', 1);
        $event = $this->makeCard('10002', 'Event', 3);
        $legality = $this->makeLegality($identity, $event, ['99999' => ['deck_limit' => 0]]);

        $this->assertTrue((new Judge())->computeLegality($legality));
    }

    public function testBannedCardOtherThanTheIdentityStillMakesTheDecklistIllegal(): void
    {
        $identity = $this->makeCard('10001', 'Identity', 1);
        $event = $this->makeCard('10002', 'Event', 3);
        $legality = $this->makeLegality($identity, $event, ['10002' => ['deck_limit' => 0]]);

        $this->assertFalse((new Judge())->computeLegality($legality));
    }
}
