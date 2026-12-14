<?php

namespace AppBundle\Controller;

use AppBundle\Entity\Mwl;
use AppBundle\Entity\Rotation;
use AppBundle\Service\CardsData;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class RotationController extends AbstractController
{
    /**
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAction(EntityManagerInterface $entityManager, CardsData $cardsData)
    {
        $r = $entityManager->createQuery("SELECT r FROM " . Rotation::class . " r ORDER BY r.dateStart DESC");

        return $this->render('/Rotation/rotation.html.twig', [
            'pagetitle'        => "Rotation",
            'pagedescription'  => "Compare the different card pools from the Standard format.",
            'rotations'        => $r->getResult(),
            'cycles_and_packs' => $cardsData->getCyclesAndPacks(),
       ]);
    }
}
