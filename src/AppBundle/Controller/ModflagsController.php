<?php

namespace AppBundle\Controller;

use AppBundle\Entity\Modflag;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Description of ModflagsController
 *
 * @author cbertolini
 */
class ModflagsController extends AbstractController
{
    /**
     * @return Response
     */
    #[IsGranted('ROLE_MODERATOR')]
    public function getAction(EntityManagerInterface $entityManager)
    {
        $modflags = $entityManager->getRepository(Modflag::class)->findAll();
        $data = array_map(function (Modflag $modflag): array {
            return $modflag->normalize();
        }, $modflags);

        $content = [
            'count' => count($data),
            'data' => $data,
        ];

        return new JsonResponse($content);
    }
}
