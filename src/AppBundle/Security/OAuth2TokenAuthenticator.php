<?php

namespace AppBundle\Security;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\User;
use AppBundle\Service\OAuth2Manager;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Guard\AbstractGuardAuthenticator;

class OAuth2TokenAuthenticator extends AbstractGuardAuthenticator
{
    /**
     * @var OAuth2Manager
     */
    private $oauth2Manager;

    public function __construct(OAuth2Manager $oauth2Manager)
    {
        $this->oauth2Manager = $oauth2Manager;
    }

    public function supports(Request $request): bool
    {
        return $this->oauth2Manager->extractBearerToken($request) !== null;
    }

    /**
     * @return string|null
     */
    public function getCredentials(Request $request)
    {
        return $this->oauth2Manager->extractBearerToken($request);
    }

    public function getUser($credentials, UserProviderInterface $userProvider): ?UserInterface
    {
        $accessToken = is_string($credentials) ? $this->oauth2Manager->findValidAccessToken($credentials) : null;
        if (!$accessToken instanceof AccessToken || !$accessToken->getUser() instanceof User) {
            throw new CustomUserMessageAuthenticationException('The access token provided is invalid.');
        }

        return $accessToken->getUser();
    }

    public function checkCredentials($credentials, UserInterface $user): bool
    {
        return true;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, $providerKey): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse(
            [
                'error' => 'invalid_grant',
                'error_description' => $exception->getMessageKey(),
            ],
            Response::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => 'Bearer realm="Service", error="invalid_grant"']
        );
    }

    public function start(Request $request, AuthenticationException $authException = null): JsonResponse
    {
        return new JsonResponse(
            [
                'error' => 'access_denied',
                'error_description' => 'OAuth2 authentication required',
            ],
            Response::HTTP_UNAUTHORIZED,
            ['WWW-Authenticate' => 'Bearer realm="Service"']
        );
    }

    public function supportsRememberMe(): bool
    {
        return false;
    }
}
