<?php

namespace AppBundle\Service;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\AuthCode;
use AppBundle\Entity\Client;
use AppBundle\Entity\RefreshToken;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class OAuth2Manager
{
    public const ACCESS_TOKEN_LIFETIME = 3600;
    public const REFRESH_TOKEN_LIFETIME = 5184000;
    public const AUTH_CODE_LIFETIME = 30;

    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * @param array<int, string> $redirectUris
     * @param array<int, string> $grantTypes
     */
    public function createClient(string $name, array $redirectUris, array $grantTypes): Client
    {
        $client = new Client();
        $client->setName($name);
        $client->setRedirectUris(array_values($redirectUris));
        $client->setAllowedGrantTypes(array_values($grantTypes));

        $this->entityManager->persist($client);
        $this->entityManager->flush();

        return $client;
    }

    public function findClientByPublicId(?string $publicId): ?Client
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }

        $pos = strpos($publicId, '_');
        if ($pos === false) {
            return null;
        }

        $id = substr($publicId, 0, $pos);
        $randomId = substr($publicId, $pos + 1);
        if (!ctype_digit($id) || $randomId === '') {
            return null;
        }

        $client = $this->entityManager->getRepository(Client::class)->findOneBy([
            'id' => (int) $id,
            'randomId' => $randomId,
        ]);

        return $client instanceof Client ? $client : null;
    }

    public function resolveRedirectUri(?string $inputUri, Client $client): ?string
    {
        $storedUris = $client->getRedirectUris();
        if ($inputUri === null || $inputUri === '') {
            if (count($storedUris) !== 1) {
                return null;
            }

            $soleUri = reset($storedUris);

            return $soleUri !== '' ? $soleUri : null;
        }

        return $this->validateRedirectUri($inputUri, $storedUris) ? $inputUri : null;
    }

    /**
     * @param array<int, string> $storedUris
     */
    public function validateRedirectUri(string $inputUri, array $storedUris): bool
    {
        if ($inputUri === '' || $storedUris === []) {
            return false;
        }

        $parsed = parse_url($inputUri);
        if ($parsed === false) {
            return false;
        }

        if (isset($parsed['path'])) {
            $path = urldecode($parsed['path']);
            if (preg_match('#/\.\.?(/|$)#', $path) === 1) {
                return false;
            }
        }

        $inputHost = parse_url($inputUri, PHP_URL_HOST);
        $inputPort = parse_url($inputUri, PHP_URL_PORT);

        foreach ($storedUris as $storedUri) {
            if (strncasecmp($inputUri, $storedUri, strlen($storedUri)) === 0) {
                if ($inputHost === parse_url($storedUri, PHP_URL_HOST)
                    && $inputPort === parse_url($storedUri, PHP_URL_PORT)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    public function createAuthCode(Client $client, User $user, string $redirectUri, ?string $scope = null): AuthCode
    {
        $authCode = new AuthCode();
        $authCode->setToken($this->generateToken());
        $authCode->setClient($client);
        $authCode->setUser($user);
        $authCode->setRedirectUri($redirectUri);
        $authCode->setExpiresAt(time() + self::AUTH_CODE_LIFETIME);
        $authCode->setScope($scope);

        $this->entityManager->persist($authCode);
        $this->entityManager->flush();

        return $authCode;
    }

    public function findAuthCode(string $code): ?AuthCode
    {
        $authCode = $this->entityManager->getRepository(AuthCode::class)->findOneBy([
            'token' => $code,
        ]);

        return $authCode instanceof AuthCode ? $authCode : null;
    }

    public function deleteAuthCode(AuthCode $authCode): void
    {
        $this->entityManager->remove($authCode);
        $this->entityManager->flush();
    }

    /**
     * @return array<string, mixed>
     */
    public function issueTokens(Client $client, User $user, ?string $scope = null, bool $issueRefreshToken = true): array
    {
        $accessToken = new AccessToken();
        $accessToken->setToken($this->generateToken());
        $accessToken->setClient($client);
        $accessToken->setUser($user);
        $accessToken->setExpiresAt(time() + self::ACCESS_TOKEN_LIFETIME);
        $accessToken->setScope($scope);
        $this->entityManager->persist($accessToken);

        $payload = [
            'access_token' => $accessToken->getToken(),
            'expires_in' => self::ACCESS_TOKEN_LIFETIME,
            'token_type' => 'bearer',
            'scope' => $scope,
        ];

        if ($issueRefreshToken) {
            $refreshToken = new RefreshToken();
            $refreshToken->setToken($this->generateToken());
            $refreshToken->setClient($client);
            $refreshToken->setUser($user);
            $refreshToken->setExpiresAt(time() + self::REFRESH_TOKEN_LIFETIME);
            $refreshToken->setScope($scope);
            $this->entityManager->persist($refreshToken);

            $payload['refresh_token'] = $refreshToken->getToken();
        }

        $this->entityManager->flush();

        return $payload;
    }

    public function findRefreshToken(string $token): ?RefreshToken
    {
        $refreshToken = $this->entityManager->getRepository(RefreshToken::class)->findOneBy([
            'token' => $token,
        ]);

        return $refreshToken instanceof RefreshToken ? $refreshToken : null;
    }

    public function deleteRefreshToken(RefreshToken $refreshToken): void
    {
        $this->entityManager->remove($refreshToken);
        $this->entityManager->flush();
    }

    public function findValidAccessToken(string $token): ?AccessToken
    {
        $accessToken = $this->entityManager->getRepository(AccessToken::class)->findOneBy([
            'token' => $token,
        ]);
        if (!$accessToken instanceof AccessToken || $accessToken->hasExpired()) {
            return null;
        }

        return $accessToken;
    }

    public function extractBearerToken(Request $request): ?string
    {
        $header = $request->headers->get('Authorization');
        if (is_string($header) && preg_match('/^Bearer\s+(\S+)$/i', trim($header), $matches) === 1) {
            return $matches[1];
        }

        $queryToken = $request->query->get('access_token');
        if (is_string($queryToken) && $queryToken !== '') {
            return $queryToken;
        }

        if (!$request->isMethod('GET')) {
            $contentType = (string) $request->headers->get('Content-Type', '');
            if (preg_match('/^application\/x-www-form-urlencoded([\s|;].*)?$/i', $contentType) === 1) {
                $bodyToken = $request->request->get('access_token');
                if (is_string($bodyToken) && $bodyToken !== '') {
                    return $bodyToken;
                }

                parse_str((string) $request->getContent(), $params);
                if (isset($params['access_token']) && is_string($params['access_token']) && $params['access_token'] !== '') {
                    return $params['access_token'];
                }
            }
        }

        return null;
    }

    private function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
