<?php

namespace AppBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class IllustratorsController extends AbstractController
{
    /**
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAction(EntityManagerInterface $entityManager)
    {
        return $this->render('/Illustrators/illustrators.html.twig', [
            'pagetitle'       => "Illustrators",
            'pagedescription' => "Credit the artists who designed the look of the game.",
        ]);
    }
}
