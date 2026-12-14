<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\MessageDigestPasswordHasher;
use Tests\AppBundle\DataFixtures\UserFixtures;

class UserMigrationControllerTest extends SmokeTestCase
{
    private const MIGRATION_TOKEN = 'test-migration-token';

    #[DataProvider('unauthorizedRequestsProvider')]
    public function testUnauthorizedWithoutOrWithWrongToken(string $method, ?string $token): void
    {
        $client = static::createClient();
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        $body = $method === 'POST' ? '{"password":"password"}' : null;
        $client->request($method, '/user_migration/' . UserFixtures::USER_PLURAL, [], [], $server, $body);

        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function unauthorizedRequestsProvider(): array
    {
        return [
            'GET missing token' => ['GET', null],
            'GET wrong token' => ['GET', 'wrong-token'],
            'POST missing token' => ['POST', null],
            'POST wrong token' => ['POST', 'wrong-token'],
        ];
    }

    public function testGetUser(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/user_migration/' . UserFixtures::USER_PLURAL,
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN]
        );
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertSame(UserFixtures::USER_PLURAL, $payload['username'] ?? null);
        $this->assertSame(UserFixtures::USER_PLURAL . '@example.org', $payload['email'] ?? null);
        $this->assertTrue($payload['enabled'] ?? null);
        $this->assertSame([UserFixtures::ID_PLURAL], $payload['attributes']['legacy_id'] ?? null);
    }

    public function testGetUnknownUserNotFound(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/user_migration/no-such-user',
            [],
            [],
            ['HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN]
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testPostValidPassword(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user_migration/' . UserFixtures::USER_PLURAL,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"password":"password"}'
        );
        $response = $client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['username' => UserFixtures::USER_PLURAL], json_decode((string) $response->getContent(), true));
    }

    public function testLegacySha512PasswordVerifiesOnMigrationAndFormLogin(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.entity_manager');
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => UserFixtures::USER_SPIDERBRO]);
        $this->assertInstanceOf(User::class, $user);

        $salt = 'legacyTestSalt123';
        $legacyHasher = new MessageDigestPasswordHasher('sha512', true, 5000);
        $legacyHash = $legacyHasher->hash('LegacyPass!99', $salt);
        $this->assertSame(88, strlen($legacyHash));

        $user->setSalt($salt);
        $user->setPassword($legacyHash);
        $entityManager->flush();
        $entityManager->clear();

        $client->request(
            'POST',
            '/user_migration/' . UserFixtures::USER_SPIDERBRO,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"password":"LegacyPass!99"}'
        );
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $this->submitLoginForm($client, UserFixtures::USER_SPIDERBRO, 'LegacyPass!99');
        $this->assertSame(302, $client->getResponse()->getStatusCode());
        $this->assertSame('http://localhost/', $client->getResponse()->headers->get('Location'));
    }

    public function testPostInvalidPasswordNotFound(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user_migration/' . UserFixtures::USER_PLURAL,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"password":"wrong-password"}'
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }

    public function testPostMissingPasswordBadRequest(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user_migration/' . UserFixtures::USER_PLURAL,
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{}'
        );

        $this->assertSame(400, $client->getResponse()->getStatusCode());
    }

    public function testPostUnknownUserNotFound(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/user_migration/no-such-user',
            [],
            [],
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . self::MIGRATION_TOKEN,
                'CONTENT_TYPE' => 'application/json',
            ],
            '{"password":"password"}'
        );

        $this->assertSame(404, $client->getResponse()->getStatusCode());
    }
}
