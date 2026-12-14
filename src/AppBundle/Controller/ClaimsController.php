<?php

namespace AppBundle\Controller;

use AppBundle\Entity\Claim;
use AppBundle\Entity\Client;
use AppBundle\Entity\Decklist;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * API Controller for Claims (decklist ranking in tournaments)
 *
 * @author cbertolini
 */
#[Route('/api/2.1/private/decklists/{decklist_id_or_uuid}/claims')]
class ClaimsController extends AbstractOauthController
{
    private function deserializeClaim(Request $request): Claim
    {
        $data = json_decode((string) $request->getContent(), true);
        if (!is_array($data)) {
            throw new BadRequestHttpException("Malformed JSON");
        }

        foreach (['name', 'url', 'rank', 'participants'] as $field) {
            if (!array_key_exists($field, $data) || !is_scalar($data[$field])) {
                throw new BadRequestHttpException(sprintf("Missing or invalid field '%s'", $field));
            }
        }

        $claim = new Claim();
        $claim->setName((string) $data['name']);
        $claim->setUrl((string) $data['url']);
        $claim->setRank((int) $data['rank']);
        $claim->setParticipants((int) $data['participants']);

        return $claim;
    }

    /**
     * Create a claim
     *
     * Example body request:
     * {
     *   "name":"Cheltenham - Proud Lion - SC",
     *   "url":"https://alwaysberunning.net/tournaments/300/cheltenham-proud-lion-sc",
     *   "rank":1,
     *   "participants":32
     * }
     *
     * @param Request $request
     */
    #[Route('', name: 'app_claims_post', methods: ['POST'])]
    public function postAction(string $decklist_id_or_uuid, Request $request, EntityManagerInterface $entityManager)
    {
        $client = $this->getOauthClient();

        $decklist_id = 0;
        $decklist_uuid = "";
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $decklist_id_or_uuid)) {
            $decklist_uuid = $decklist_id_or_uuid;
        } elseif (preg_match('/^\d+$/', $decklist_id_or_uuid)) {
            $decklist_id = intval($decklist_id_or_uuid);
        } else {
            throw $this->createNotFoundException();
        }

        /** @var Decklist|null $decklist */
        $decklist = null;
        if ($decklist_id > 0) {
            $decklist = $entityManager->getRepository(Decklist::class)->find($decklist_id);
        } else {
            $decklist = $entityManager->getRepository(Decklist::class)->findOneBy(['uuid' => $decklist_uuid]);
        }
        if (!$decklist) {
            throw $this->createNotFoundException();
        }
        /** @var Claim $claim */
        $claim = $this->deserializeClaim($request);
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $claim->setDecklist($decklist);
        $claim->setClient($client);
        $claim->setUser($user);
        $entityManager->persist($claim);
        $entityManager->flush();

        $jsend = $this->getJsendResponse('success', ['claim' => $claim->normalize()]);
        // TODO(plural): Update claims code with necro to send UUID
        $url = $this->generateUrl('app_claims_get', ['decklist_id_or_uuid' => $decklist_id_or_uuid, 'id' => $claim->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->createJsonResponse($jsend, 201, ['Location' => $url]);
    }

    /**
     * @param string $decklist_id_or_uuid
     * @param int $id
     * @return Claim
     */
    protected function retrieveClaim(string $decklist_id_or_uuid, int $id, EntityManagerInterface $entityManager)
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $client = $this->getOauthClient();

        $decklist_id = 0;
        $decklist_uuid = "";
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $decklist_id_or_uuid)) {
            $decklist_uuid = $decklist_id_or_uuid;
        } elseif (preg_match('/^\d+$/', $decklist_id_or_uuid)) {
            $decklist_id = intval($decklist_id_or_uuid);
        } else {
            throw $this->createNotFoundException();
        }

        /** @var Decklist|null $decklist */
        $decklist = null;
        if ($decklist_id > 0) {
            $decklist = $entityManager->getRepository(Decklist::class)->find($decklist_id);
        } else {
            $decklist = $entityManager->getRepository(Decklist::class)->findOneBy(['uuid' => $decklist_uuid]);
        }
        if (!$decklist) {
            throw $this->createNotFoundException();
        }
        /** @var Claim|null $claim */
        $claim = $entityManager->getRepository(Claim::class)->find($id);
        if (!$claim instanceof Claim) {
            throw $this->createNotFoundException();
        }
        if ($claim->getDecklist()->getId() !== $decklist->getId()) {
            throw $this->createNotFoundException();
        }
        if ($claim->getClient()->getId() !== $client->getId()) {
            throw $this->createAccessDeniedException();
        }
        if ($claim->getUser()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        return $claim;
    }

    /**
     * Return a claim
     * @param integer $id
     */
    #[Route('/{id}', name: 'app_claims_get', methods: ['GET'])]
    public function getAction(string $decklist_id_or_uuid, $id, EntityManagerInterface $entityManager)
    {
        $claim = $this->retrieveClaim($decklist_id_or_uuid, $id, $entityManager);
        $jsend = $this->getJsendResponse('success', ['claim' => $claim->normalize()]);
        return $this->createJsonResponse($jsend);
    }

    /**
     * Update a claim
     * @param integer $id
     */
    #[Route('/{id}', name: 'app_claims_put', methods: ['PUT'])]
    public function putAction(string $decklist_id_or_uuid, int $id, Request $request, EntityManagerInterface $entityManager)
    {
        $this->getOauthClient();

        $claim = $this->retrieveClaim($decklist_id_or_uuid, $id, $entityManager);
        /** @var Claim $updatingClaim */
        $updatingClaim = $this->deserializeClaim($request);
        $claim->setName($updatingClaim->getName());
        $claim->setRank($updatingClaim->getRank());
        $claim->setParticipants($updatingClaim->getParticipants());
        $claim->setUrl($updatingClaim->getUrl());

        $entityManager->flush();

        $jsend = $this->getJsendResponse('success', ['claim' => $claim->normalize()]);

        return $this->createJsonResponse($jsend);
    }

    /**
     * Delete a claim
     * @param integer $id
     */
    #[Route('/{id}', name: 'app_claims_delete', methods: ['DELETE'])]
    public function deleteAction(string $decklist_id_or_uuid, int $id, EntityManagerInterface $entityManager)
    {
        $this->getOauthClient();

        $claim = $this->retrieveClaim($decklist_id_or_uuid, $id, $entityManager);

        $entityManager->remove($claim);
        $entityManager->flush();

        $jsend = $this->getJsendResponse('success');

        return $this->createJsonResponse($jsend);
    }
}
