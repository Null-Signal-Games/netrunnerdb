<?php

namespace AppBundle\Controller;

use AppBundle\Entity\AuthCode;
use AppBundle\Entity\Client;
use AppBundle\Entity\RefreshToken;
use AppBundle\Entity\User;
use AppBundle\Service\OAuth2Manager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class OAuth2Controller extends AbstractController
{
    /**
     * @var OAuth2Manager
     */
    private $oauth2Manager;

    public function __construct(OAuth2Manager $oauth2Manager)
    {
        $this->oauth2Manager = $oauth2Manager;
    }

    public function authorizeAction(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('This user does not have access to this section.');
        }

        $clientId = $this->getAuthorizeParam($request, 'client_id');
        $responseType = $this->getAuthorizeParam($request, 'response_type');
        $redirectUri = $this->getAuthorizeParam($request, 'redirect_uri');
        $state = $this->getAuthorizeParam($request, 'state');
        $scope = $this->getAuthorizeParam($request, 'scope');

        $client = $this->oauth2Manager->findClientByPublicId($clientId);
        if (!$client instanceof Client) {
            throw $this->createNotFoundException('Client not found.');
        }

        $resolvedRedirectUri = $this->oauth2Manager->resolveRedirectUri($redirectUri, $client);
        if ($resolvedRedirectUri === null) {
            return $this->jsonError('redirect_uri_mismatch', 'The redirect URI provided does not match registered URI(s).');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('oauth2_authorize', (string) $request->request->get('_csrf_token'))) {
                return $this->jsonError('invalid_request', 'Invalid CSRF token.');
            }

            if ($responseType === null || $responseType === '') {
                return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                    'error' => 'invalid_request',
                    'error_description' => 'Invalid response type.',
                    'state' => $state,
                ]));
            }

            if ($responseType !== 'code' && $responseType !== 'token') {
                return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                    'error' => 'unsupported_response_type',
                    'state' => $state,
                ]));
            }

            $useFragment = ($responseType === 'token');

            if (!$request->request->has('accepted')) {
                return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                    'error' => 'access_denied',
                    'error_description' => 'The user denied access to your application',
                    'state' => $state,
                ], $useFragment));
            }

            $normalizedScope = ($scope !== null && $scope !== '') ? $scope : null;

            if ($responseType === 'code') {
                if (!in_array('authorization_code', $client->getAllowedGrantTypes(), true)) {
                    return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                        'error' => 'unauthorized_client',
                        'state' => $state,
                    ]));
                }

                $authCode = $this->oauth2Manager->createAuthCode($client, $user, $resolvedRedirectUri, $normalizedScope);

                return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                    'code' => $authCode->getToken(),
                    'state' => $state,
                ]));
            }

            if (!in_array('token', $client->getAllowedGrantTypes(), true)) {
                return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, [
                    'error' => 'unauthorized_client',
                    'state' => $state,
                ], true));
            }

            $tokenData = $this->oauth2Manager->issueTokens($client, $user, $normalizedScope, false);
            $tokenData['state'] = $state;

            return new RedirectResponse($this->buildRedirectUrl($resolvedRedirectUri, $tokenData, true));
        }

        return $this->render('/OAuth2/authorize.html.twig', [
            'client' => $client,
            'client_id' => $clientId,
            'response_type' => $responseType ?? '',
            'redirect_uri' => $resolvedRedirectUri,
            'state' => $state ?? '',
            'scope' => $scope ?? '',
        ]);
    }

    public function tokenAction(Request $request): Response
    {
        $params = $request->isMethod('POST') ? $request->request->all() : $request->query->all();

        $grantType = isset($params['grant_type']) && is_string($params['grant_type']) ? $params['grant_type'] : '';
        if ($grantType === '') {
            return $this->jsonError('invalid_request', 'Invalid grant_type parameter or parameter missing');
        }

        [$clientId, $clientSecret] = $this->extractClientCredentials($request, $params);
        $client = $this->oauth2Manager->findClientByPublicId($clientId);
        if (!$client instanceof Client || !$client->checkSecret($clientSecret)) {
            return $this->jsonError('invalid_client', 'The client credentials are invalid');
        }

        if (!in_array($grantType, $client->getAllowedGrantTypes(), true)) {
            return $this->jsonError('unauthorized_client', 'The grant type is unauthorized for this client_id');
        }

        if ($grantType === 'authorization_code') {
            $code = isset($params['code']) && is_string($params['code']) ? $params['code'] : '';
            if ($code === '') {
                return $this->jsonError('invalid_request', 'Missing parameter. "code" is required');
            }

            $authCode = $this->oauth2Manager->findAuthCode($code);
            $authCodeClient = $authCode instanceof AuthCode ? $authCode->getClient() : null;
            if (!$authCode instanceof AuthCode || !$authCodeClient instanceof Client || $authCodeClient->getId() !== $client->getId()) {
                return $this->jsonError('invalid_grant', "Code doesn't exist or is invalid for the client");
            }

            $redirectUri = isset($params['redirect_uri']) && is_string($params['redirect_uri']) ? $params['redirect_uri'] : '';
            if ($redirectUri !== '' && !$this->oauth2Manager->validateRedirectUri($redirectUri, [$authCode->getRedirectUri()])) {
                return $this->jsonError('redirect_uri_mismatch', 'The redirect URI is missing or do not match');
            }

            if ($authCode->hasExpired()) {
                $this->oauth2Manager->deleteAuthCode($authCode);

                return $this->jsonError('invalid_grant', 'The authorization code has expired');
            }

            $user = $authCode->getUser();
            if (!$user instanceof User) {
                $this->oauth2Manager->deleteAuthCode($authCode);

                return $this->jsonError('invalid_grant', 'Authorization code has no associated user');
            }

            $tokenData = $this->oauth2Manager->issueTokens($client, $user, $authCode->getScope(), true);
            $this->oauth2Manager->deleteAuthCode($authCode);

            return new JsonResponse($tokenData, Response::HTTP_OK, [
                'Cache-Control' => 'no-store',
                'Pragma' => 'no-cache',
            ]);
        }

        if ($grantType === 'refresh_token') {
            $refreshTokenValue = isset($params['refresh_token']) && is_string($params['refresh_token']) ? $params['refresh_token'] : '';
            if ($refreshTokenValue === '') {
                return $this->jsonError('invalid_request', 'No "refresh_token" parameter found');
            }

            $refreshToken = $this->oauth2Manager->findRefreshToken($refreshTokenValue);
            $refreshTokenClient = $refreshToken instanceof RefreshToken ? $refreshToken->getClient() : null;
            if (!$refreshToken instanceof RefreshToken || !$refreshTokenClient instanceof Client || $refreshTokenClient->getId() !== $client->getId()) {
                return $this->jsonError('invalid_grant', 'Invalid refresh token');
            }

            if ($refreshToken->hasExpired()) {
                $this->oauth2Manager->deleteRefreshToken($refreshToken);

                return $this->jsonError('invalid_grant', 'Refresh token has expired');
            }

            $user = $refreshToken->getUser();
            if (!$user instanceof User) {
                $this->oauth2Manager->deleteRefreshToken($refreshToken);

                return $this->jsonError('invalid_grant', 'Refresh token has no associated user');
            }

            $tokenData = $this->oauth2Manager->issueTokens($client, $user, $refreshToken->getScope(), true);
            $this->oauth2Manager->deleteRefreshToken($refreshToken);

            return new JsonResponse($tokenData, Response::HTTP_OK, [
                'Cache-Control' => 'no-store',
                'Pragma' => 'no-cache',
            ]);
        }

        return $this->jsonError('unsupported_grant_type', 'Unsupported grant type');
    }

    private function getAuthorizeParam(Request $request, string $name): ?string
    {
        $value = $request->isMethod('POST')
            ? $request->request->get($name, $request->query->get($name))
            : $request->query->get($name);

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function extractClientCredentials(Request $request, array $params): array
    {
        $authUser = $request->server->get('PHP_AUTH_USER');
        $authPw = $request->server->get('PHP_AUTH_PW');
        if (is_string($authUser) && $authUser !== '') {
            return [$authUser, is_string($authPw) ? $authPw : null];
        }

        $authHeader = $request->headers->get('Authorization');
        if (is_string($authHeader) && preg_match('/^Basic\s+(.+)$/i', trim($authHeader), $matches) === 1) {
            $decoded = base64_decode($matches[1], true);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                [$rawId, $rawSecret] = explode(':', $decoded, 2);

                return [urldecode($rawId), urldecode($rawSecret)];
            }
        }

        $clientId = $params['client_id'] ?? null;
        if (is_string($clientId) && $clientId !== '') {
            $clientSecret = $params['client_secret'] ?? null;

            return [$clientId, is_string($clientSecret) ? $clientSecret : null];
        }

        return [null, null];
    }

    private function jsonError(string $error, string $description, int $status = Response::HTTP_BAD_REQUEST): JsonResponse
    {
        return new JsonResponse(
            [
                'error' => $error,
                'error_description' => $description,
            ],
            $status,
            [
                'Cache-Control' => 'no-store',
                'Pragma' => 'no-cache',
            ]
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    private function buildRedirectUrl(string $baseUri, array $params, bool $useFragment = false): string
    {
        $filtered = array_filter($params, static function ($value): bool {
            return $value !== null && $value !== '';
        });

        $parts = parse_url($baseUri);
        if ($parts === false) {
            return $baseUri;
        }

        $key = $useFragment ? 'fragment' : 'query';
        $encoded = http_build_query($filtered);
        if ($encoded !== '') {
            $parts[$key] = isset($parts[$key]) && $parts[$key] !== ''
                ? $parts[$key] . '&' . $encoded
                : $encoded;
        }

        $userInfo = '';
        if (isset($parts['user'])) {
            $userInfo = $parts['user'] . (isset($parts['pass']) ? ':' . $parts['pass'] : '') . '@';
        }

        return (isset($parts['scheme']) ? $parts['scheme'] . '://' : '')
            . $userInfo
            . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '')
            . ($parts['path'] ?? '')
            . (isset($parts['query']) ? '?' . $parts['query'] : '')
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
