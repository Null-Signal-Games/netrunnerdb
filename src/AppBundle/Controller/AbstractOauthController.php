<?php

namespace AppBundle\Controller;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\Client;
use FOS\OAuthServerBundle\Entity\AccessTokenManager;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Description of AbstractOauthController
 *
 * @author cbertolini
 */
abstract class AbstractOauthController extends Controller
{
    /** @var AccessTokenManager $accessTokenManager */
    private $accessTokenManager;

    public function __construct(AccessTokenManager $accessTokenManager)
    {
        $this->accessTokenManager = $accessTokenManager;
    }

    /**
     * @return Client
     */
    public function getOauthClient(): Client
    {
        $token = $this
            ->accessTokenManager
            ->findTokenBy([
                'user' => $this->getUser(),
            ]);
        if (!$token instanceof AccessToken) {
            throw $this->createAccessDeniedException();
        }

        return $token->getClient();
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
