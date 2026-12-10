<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use AppBundle\Entity\Client as OAuthClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\AppBundle\DataFixtures\UserFixtures;

class OAuth2FlowTest extends SmokeTestCase
{
    public function testAuthorizeRedirectsAnonymousUserToOauthLogin(): void
    {
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient(
            $client,
            ['http://localhost:8080/oauth/callback'],
            ['authorization_code', 'refresh_token']
        );

        $client->request('GET', '/oauth/v2/auth?' . http_build_query([
            'client_id' => $oauthClient->getPublicId(),
            'response_type' => 'code',
            'redirect_uri' => 'http://localhost:8080/oauth/callback',
            'state' => 'anon-state',
        ]));

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/oauth/v2/auth_login', $response->headers->get('Location'));
    }

    public function testAuthorizeUnknownClientReturnsNotFound(): void
    {
        $client = static::createClient();
        $this->loginOnOAuthFirewall($client, UserFixtures::USER_PLURAL, 'password');

        $client->request('GET', '/oauth/v2/auth?' . http_build_query([
            'client_id' => 'unknownclient',
            'response_type' => 'code',
            'redirect_uri' => 'http://localhost:8080/oauth/callback',
            'state' => 'bad-client',
        ]));

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testAuthorizeRejectRedirectsWithAccessDeniedError(): void
    {
        $redirectUri = 'http://localhost:8080/api/doc/oauth2-redirect';
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient($client, [$redirectUri], ['authorization_code', 'refresh_token']);
        $this->loginOnOAuthFirewall($client, UserFixtures::USER_PLURAL, 'password');

        $params = $this->authorizeAndExtractRedirect($client, $oauthClient, $redirectUri, 'reject-state', 'rejected');

        $this->assertSame('access_denied', $params['error'] ?? null);
        $this->assertSame('reject-state', $params['state'] ?? null);
        $this->assertArrayNotHasKey('code', $params);
    }

    public function testAuthorizationCodeFlowWithFormBodyAndRefreshToken(): void
    {
        $redirectUri = 'http://localhost:8080/api/doc/oauth2-redirect';
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient($client, [$redirectUri], ['authorization_code', 'refresh_token']);
        $this->loginOnOAuthFirewall($client, UserFixtures::USER_PLURAL, 'password');

        $params = $this->authorizeAndExtractRedirect($client, $oauthClient, $redirectUri, 'flow-state', 'accepted');
        $code = $params['code'] ?? null;
        $this->assertIsString($code);
        $this->assertNotSame('', $code);
        $this->assertSame('flow-state', $params['state'] ?? null);

        // Exchange authorization code using form body credentials
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $oauthClient->getPublicId(),
            'client_secret' => $oauthClient->getSecret(),
        ]);

        $tokenResponse = $client->getResponse();
        $this->assertSame(200, $tokenResponse->getStatusCode());
        $tokenPayload = json_decode((string) $tokenResponse->getContent(), true);
        $this->assertIsArray($tokenPayload);
        $accessToken = $tokenPayload['access_token'] ?? null;
        $refreshToken = $tokenPayload['refresh_token'] ?? null;
        $this->assertIsString($accessToken);
        $this->assertNotSame('', $accessToken);
        $this->assertIsString($refreshToken);
        $this->assertNotSame('', $refreshToken);
        $this->assertSame('bearer', strtolower((string) ($tokenPayload['token_type'] ?? '')));
        $this->assertIsInt($tokenPayload['expires_in'] ?? null);
        $this->assertGreaterThan(0, $tokenPayload['expires_in']);

        // Authorization codes must be single-use
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $oauthClient->getPublicId(),
            'client_secret' => $oauthClient->getSecret(),
        ]);
        $replayResponse = $client->getResponse();
        $this->assertSame(400, $replayResponse->getStatusCode());
        $replayPayload = json_decode((string) $replayResponse->getContent(), true);
        $this->assertSame('invalid_grant', $replayPayload['error'] ?? null);

        // Authenticate with Authorization: Bearer header
        $accountPayload = $this->assertPrivateApiResponse('/api/2.0/private/account/info', $accessToken, 'GET', null, 1);
        $this->assertSame(UserFixtures::USER_PLURAL, $accountPayload['data'][0]['username'] ?? null);

        // Authenticate with ?access_token= query parameter
        static::ensureKernelShutdown();
        $queryClient = static::createClient();
        $queryClient->request('GET', '/api/2.0/private/account/info?access_token=' . urlencode($accessToken));
        $this->assertSame(200, $queryClient->getResponse()->getStatusCode());
        $queryPayload = json_decode((string) $queryClient->getResponse()->getContent(), true);
        $this->assertSame(UserFixtures::USER_PLURAL, $queryPayload['data'][0]['username'] ?? null);

        // Refresh token exchange
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $oauthClient->getPublicId(),
            'client_secret' => $oauthClient->getSecret(),
        ]);
        $refreshResponse = $client->getResponse();
        $this->assertSame(200, $refreshResponse->getStatusCode());
        $refreshPayload = json_decode((string) $refreshResponse->getContent(), true);
        $this->assertIsArray($refreshPayload);
        $newAccessToken = $refreshPayload['access_token'] ?? null;
        $this->assertIsString($newAccessToken);
        $this->assertNotSame('', $newAccessToken);
        $this->assertNotSame($accessToken, $newAccessToken);

        $refreshedAccount = $this->assertPrivateApiResponse('/api/2.0/private/account/info', $newAccessToken, 'GET', null, 1);
        $this->assertSame(UserFixtures::USER_PLURAL, $refreshedAccount['data'][0]['username'] ?? null);

        // Rotated refresh token should fail
        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $oauthClient->getPublicId(),
            'client_secret' => $oauthClient->getSecret(),
        ]);
        $reusedRefreshResponse = $client->getResponse();
        $this->assertSame(400, $reusedRefreshResponse->getStatusCode());
        $reusedRefreshPayload = json_decode((string) $reusedRefreshResponse->getContent(), true);
        $this->assertSame('invalid_grant', $reusedRefreshPayload['error'] ?? null);
    }

    public function testTokenExchangeSupportsHttpBasicAuth(): void
    {
        $redirectUri = 'http://localhost:8080/api/doc/oauth2-redirect';
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient($client, [$redirectUri], ['authorization_code']);
        $this->loginOnOAuthFirewall($client, UserFixtures::USER_PLURAL, 'password');

        $params = $this->authorizeAndExtractRedirect($client, $oauthClient, $redirectUri, 'basic-state', 'accepted');
        $code = $params['code'] ?? '';
        $this->assertNotSame('', $code);

        $client->request(
            'POST',
            '/oauth/v2/token',
            [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
            ],
            [],
            [
                'PHP_AUTH_USER' => $oauthClient->getPublicId(),
                'PHP_AUTH_PW' => $oauthClient->getSecret(),
            ]
        );

        $response = $client->getResponse();
        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $accessToken = $payload['access_token'] ?? null;
        $this->assertIsString($accessToken);

        $accountPayload = $this->assertPrivateApiResponse('/api/2.0/private/account/info', $accessToken, 'GET', null, 1);
        $this->assertSame(UserFixtures::USER_PLURAL, $accountPayload['data'][0]['username'] ?? null);
    }

    public function testTokenExchangeSupportsAuthorizationBasicHeader(): void
    {
        $redirectUri = 'http://localhost:8080/api/doc/oauth2-redirect';
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient($client, [$redirectUri], ['authorization_code']);
        $this->loginOnOAuthFirewall($client, UserFixtures::USER_PLURAL, 'password');

        $params = $this->authorizeAndExtractRedirect($client, $oauthClient, $redirectUri, 'raw-basic-state', 'accepted');
        $code = $params['code'] ?? '';
        $this->assertNotSame('', $code);

        $basicCredentials = base64_encode($oauthClient->getPublicId() . ':' . $oauthClient->getSecret());
        $client->request(
            'POST',
            '/oauth/v2/token',
            [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
            ],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Basic ' . $basicCredentials,
            ]
        );

        $response = $client->getResponse();
        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $accessToken = $payload['access_token'] ?? null;
        $this->assertIsString($accessToken);

        $accountPayload = $this->assertPrivateApiResponse('/api/2.0/private/account/info', $accessToken, 'GET', null, 1);
        $this->assertSame(UserFixtures::USER_PLURAL, $accountPayload['data'][0]['username'] ?? null);
    }

    public function testTokenEndpointRejectsInvalidClientCredentials(): void
    {
        $redirectUri = 'http://localhost:8080/api/doc/oauth2-redirect';
        $client = static::createClient();
        $oauthClient = $this->createOAuthClient($client, [$redirectUri], ['authorization_code']);

        $client->request('POST', '/oauth/v2/token', [
            'grant_type' => 'authorization_code',
            'code' => 'nonexistent-code',
            'redirect_uri' => $redirectUri,
            'client_id' => $oauthClient->getPublicId(),
            'client_secret' => 'wrong-secret',
        ]);

        $response = $client->getResponse();
        $this->assertSame(400, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertSame('invalid_client', $payload['error'] ?? null);
    }

    public function testCreateClientCommandCreatesPersistedClient(): void
    {
        $kernel = static::bootKernel();
        $application = new Application($kernel);
        $command = $application->find('app:oauth-server:client:create');

        $tester = new CommandTester($command);
        $exitCode = $tester->execute([
            'command' => $command->getName(),
            '--client-name' => 'Smoke Test CLI Client',
            '--redirect-uri' => ['http://localhost:8080/callback-a', 'http://localhost:8080/callback-b'],
            '--grant-type' => ['authorization_code', 'refresh_token'],
        ]);

        $this->assertSame(0, $exitCode);
        $output = $tester->getDisplay();
        $this->assertSame(
            1,
            preg_match('/public id (\S+), secret (\S+)/', $output, $matches),
            'Unexpected command output: ' . $output
        );
        $publicId = $matches[1];
        $secret = $matches[2];
        $parts = explode('_', $publicId, 2);
        $this->assertCount(2, $parts);

        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $persisted = $entityManager->getRepository(OAuthClient::class)->find((int) $parts[0]);
        $this->assertInstanceOf(OAuthClient::class, $persisted);
        $this->assertSame($publicId, $persisted->getPublicId());
        $this->assertSame($secret, $persisted->getSecret());
        $this->assertSame('Smoke Test CLI Client', $persisted->getName());
        $this->assertSame(
            ['http://localhost:8080/callback-a', 'http://localhost:8080/callback-b'],
            $persisted->getRedirectUris()
        );
        $this->assertSame(['authorization_code', 'refresh_token'], $persisted->getAllowedGrantTypes());
    }

    /**
     * @param list<string> $redirectUris
     * @param list<string> $grantTypes
     */
    private function createOAuthClient(KernelBrowser $browser, array $redirectUris, array $grantTypes): OAuthClient
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');

        $oauthClient = new OAuthClient();
        $oauthClient->setName('Flow Test OAuth Client');
        $oauthClient->setRedirectUris($redirectUris);
        $oauthClient->setAllowedGrantTypes($grantTypes);

        $entityManager->persist($oauthClient);
        $entityManager->flush();

        return $oauthClient;
    }

    private function loginOnOAuthFirewall(KernelBrowser $browser, string $username, string $password): void
    {
        $crawler = $browser->request('GET', '/oauth/v2/auth_login');
        $this->assertSame(200, $browser->getResponse()->getStatusCode());

        $form = $crawler->filter('form#login')->form([
            '_username' => $username,
            '_password' => $password,
        ]);
        $browser->submit($form);
        $this->assertSame(302, $browser->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, string>
     */
    private function authorizeAndExtractRedirect(
        KernelBrowser $browser,
        OAuthClient $oauthClient,
        string $redirectUri,
        string $state,
        string $buttonName
    ): array {
        $crawler = $browser->request('GET', '/oauth/v2/auth?' . http_build_query([
            'client_id' => $oauthClient->getPublicId(),
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]));

        $this->assertSame(200, $browser->getResponse()->getStatusCode());
        $this->assertStringContainsString($oauthClient->getName(), $crawler->text());

        $button = $crawler->filter('input[name="' . $buttonName . '"]');
        $this->assertSame(1, $button->count());
        $browser->submit($button->form());

        $response = $browser->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith($redirectUri . '?', $location);

        $query = (string) parse_url($location, PHP_URL_QUERY);
        $parsed = [];
        parse_str($query, $parsed);

        /** @var array<string, string> $parsed */
        return $parsed;
    }
}
