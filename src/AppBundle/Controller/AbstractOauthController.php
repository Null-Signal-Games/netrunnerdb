<?php

namespace AppBundle\Controller;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\Client;
use AppBundle\Service\OAuth2Manager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Description of AbstractOauthController
 *
 * @author cbertolini
 */
abstract class AbstractOauthController extends AbstractController
{
    /** @var OAuth2Manager $oauth2Manager */
    private $oauth2Manager;

    /** @var RequestStack $requestStack */
    private $requestStack;

    public function __construct(OAuth2Manager $oauth2Manager, RequestStack $requestStack)
    {
        $this->oauth2Manager = $oauth2Manager;
        $this->requestStack = $requestStack;
    }

    /**
     * @return Client
     */
    public function getOauthClient(): Client
    {
        $request = $this->requestStack->getCurrentRequest();
        $tokenString = $request !== null ? $this->oauth2Manager->extractBearerToken($request) : null;
        $token = $tokenString !== null ? $this->oauth2Manager->findValidAccessToken($tokenString) : null;
        if (!$token instanceof AccessToken) {
            throw $this->createAccessDeniedException();
        }

        $client = $token->getClient();
        if (!$client instanceof Client) {
            throw $this->createAccessDeniedException();
        }

        return $client;
    }

    /**
     * @param string      $status
     * @param array       $data
     * @param string|null $message
     * @return array
     */
    public function getJsendResponse(string $status, array $data = [], ?string $message = null): array
    {
        $response = [
            "status" => $status,
            "data"   => $data,
        ];

        if (isset($message)) {
            $response['message'] = $message;
        }

        return $response;
    }

    /**
     * @param array $data
     * @param int   $status
     * @param array $headers
     * @return Response
     */
    public function createJsonResponse(array $data, int $status = 200, array $headers = []): Response
    {
        return new JsonResponse($data, $status, $headers);
    }
}
