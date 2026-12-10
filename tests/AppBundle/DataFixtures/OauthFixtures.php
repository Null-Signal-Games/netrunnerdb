<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\AccessToken;
use AppBundle\Entity\Client;
use AppBundle\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class OauthFixtures extends Fixture implements DependentFixtureInterface
{
    public const TOKEN_PLURAL = 'test-oauth-token-plural';
    public const TOKEN_EVIE = 'test-oauth-token-evie';
    public const TOKEN_SPIDERBRO_CLIENT2 = 'test-oauth-token-spiderbro-client2';
    public const TOKEN_EXPIRED = 'test-oauth-token-expired';

    /**
     * @return list<class-string<Fixture>>
     */
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        $client1 = new Client();
        $client1->setName('Test OAuth Client 1');

        $client2 = new Client();
        $client2->setName('Test OAuth Client 2');

        $manager->persist($client1);
        $manager->persist($client2);

        $tokenDefinitions = [
            [
                'user' => UserFixtures::USER_PLURAL,
                'client' => $client1,
                'token' => self::TOKEN_PLURAL,
                'expiresAt' => time() + 86400 * 30,
            ],
            [
                'user' => UserFixtures::USER_EVIE,
                'client' => $client1,
                'token' => self::TOKEN_EVIE,
                'expiresAt' => time() + 86400 * 30,
            ],
            [
                'user' => UserFixtures::USER_SPIDERBRO,
                'client' => $client2,
                'token' => self::TOKEN_SPIDERBRO_CLIENT2,
                'expiresAt' => time() + 86400 * 30,
            ],
            [
                'user' => UserFixtures::USER_JOSIE,
                'client' => $client1,
                'token' => self::TOKEN_EXPIRED,
                'expiresAt' => time() - 3600,
            ],
        ];

        foreach ($tokenDefinitions as $def) {
            /** @var User $user */
            $user = $this->getReference(UserFixtures::REFERENCE_PREFIX . $def['user'], User::class);

            $accessToken = new AccessToken();
            $accessToken->setUser($user);
            $accessToken->setClient($def['client']);
            $accessToken->setToken($def['token']);
            $accessToken->setExpiresAt($def['expiresAt']);

            $manager->persist($accessToken);
        }

        $manager->flush();
    }
}
