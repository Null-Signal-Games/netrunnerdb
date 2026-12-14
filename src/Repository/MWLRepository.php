<?php

namespace App\Repository;

use Doctrine\ORM\EntityRepository;

class MWLRepository extends EntityRepository
{
    private function findActiveMWLs()
    {
        return $this->findBy(['active' => 1], ['dateStart' => 'DESC']);
    }

    public function getBannedCardCodes() {
        $activeMWLs = $this->findActiveMWLs();
        $result = [];
        foreach ($activeMWLs as $mwl) {
            $result = array_merge($result, $mwl->getBannedCardCodes());
        }

        return $result;
    }
}
