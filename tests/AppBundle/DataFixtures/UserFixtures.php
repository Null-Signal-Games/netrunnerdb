<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use AppBundle\Entity\User;
use AppBundle\Security\UserProvider;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class UserFixtures extends Fixture
{
    use AssignedIdTrait;

    public const ID_PLURAL = 1;
    public const ID_SPIDERBRO = 2;
    public const ID_EVIE = 3;
    public const ID_JOSIE = 4;
    public const ID_SINDARIN = 5;
    public const ID_LOCKS = 6;
    public const ID_LIA = 7;
    public const ID_STWYDE = 8;

    public const USER_PLURAL = 'plural';
    public const USER_SPIDERBRO = 'spiderbro';
    public const USER_EVIE = 'evie';
    public const USER_JOSIE = 'josie';
    public const USER_SINDARIN = 'sindarin';
    public const USER_LOCKS = 'locks';
    public const USER_LIA = 'lia';
    public const USER_STWYDE = 'stwyde';
    public const REFERENCE_PREFIX = 'user-';

    private UserPasswordEncoderInterface $passwordEncoder;

    public function __construct(UserPasswordEncoderInterface $passwordEncoder)
    {
        $this->passwordEncoder = $passwordEncoder;
    }

    public function load(ObjectManager $manager): void
    {
        $users = [
            self::USER_PLURAL => [
                'id' => self::ID_PLURAL,
                'roles' => ['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_MODERATOR', 'ROLE_GURU'],
                'faction' => 'shaper',
                'shareDecks' => true,
                'donation' => 100,
                'reputation' => 500,
            ],
            self::USER_SPIDERBRO => [
                'id' => self::ID_SPIDERBRO,
                'roles' => ['ROLE_USER'],
                'faction' => 'anarch',
                'shareDecks' => true,
                'donation' => 50,
                'reputation' => 250,
            ],
            self::USER_EVIE => [
                'id' => self::ID_EVIE,
                'roles' => ['ROLE_USER'],
                'faction' => 'criminal',
                'shareDecks' => false,
                'donation' => 0,
                'reputation' => 150,
            ],
            self::USER_JOSIE => [
                'id' => self::ID_JOSIE,
                'roles' => ['ROLE_USER'],
                'faction' => 'haas-bioroid',
                'shareDecks' => true,
                'donation' => 25,
                'reputation' => 100,
            ],
            self::USER_SINDARIN => [
                'id' => self::ID_SINDARIN,
                'roles' => ['ROLE_USER'],
                'faction' => 'jinteki',
                'shareDecks' => false,
                'donation' => 0,
                'reputation' => 100,
            ],
            self::USER_LOCKS => [
                'id' => self::ID_LOCKS,
                'roles' => ['ROLE_USER'],
                'faction' => 'nbn',
                'shareDecks' => true,
                'donation' => 0,
                'reputation' => 100,
            ],
            self::USER_LIA => [
                'id' => self::ID_LIA,
                'roles' => ['ROLE_USER'],
                'faction' => 'weyland-consortium',
                'shareDecks' => false,
                'donation' => 0,
                'reputation' => 100,
            ],
            self::USER_STWYDE => [
                'id' => self::ID_STWYDE,
                'roles' => ['ROLE_USER'],
                'faction' => 'shaper',
                'shareDecks' => true,
                'donation' => 25,
                'reputation' => 200,
            ],
        ];

        $creation = new \DateTime('2025-01-01 00:00:00');

        $this->withAssignedIds($manager, User::class, function (ClassMetadata $metadata) use ($manager, $users, $creation): void {
            foreach ($users as $username => $config) {
                $email = $username . '@example.org';
                $salt = rtrim(str_replace('+', '.', base64_encode(random_bytes(32))), '=');

                $user = new User();
                $metadata->setIdentifierValues($user, ['id' => $config['id']]);
                $user->setUsername($username);
                $user->setUsernameCanonical(UserProvider::canonicalize($username));
                $user->setEmail($email);
                $user->setEmailCanonical(UserProvider::canonicalize($email));
                $user->setEnabled(true);
                $user->setSalt($salt);
                $user->setPassword($this->passwordEncoder->encodePassword($user, 'password'));
                $user->setRoles($config['roles']);
                $user->setFaction($config['faction']);
                $user->setShareDecks($config['shareDecks']);
                $user->setDonation($config['donation']);
                $user->setReputation($config['reputation']);
                $user->setCreation($creation);

                $manager->persist($user);
                $this->addReference(self::REFERENCE_PREFIX . $username, $user);
            }

            $manager->flush();
        });
    }
}
