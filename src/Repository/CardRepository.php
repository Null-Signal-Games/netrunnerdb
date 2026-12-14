<?php

namespace App\Repository;

use App\Entity\Card;
use App\Entity\Faction;
use Doctrine\ORM\EntityRepository;

class CardRepository extends EntityRepository
{
    public function findAll(): array
    {
        return $this->findBy([], ['code' => 'ASC']);
    }

    public function findByFaction(Faction $faction)
    {
        $queryBuilder = $this->getEntityManager()->createQueryBuilder();
        $queryBuilder
            ->select('c')
            ->from(Card::class, 'c')
            ->join('c.pack', 'p')
            ->join('c.type', 't')
            ->where('c.faction=:faction')
            ->setParameter('faction', $faction)
            ->andWhere('t.code=:type')
            ->setParameter('type', 'identity')
            ->andWhere('p.dateRelease is not null');

        $identities = $queryBuilder->getQuery()->getResult();

        return $identities;
    }
}