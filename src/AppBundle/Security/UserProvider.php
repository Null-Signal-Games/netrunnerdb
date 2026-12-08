<?php

namespace AppBundle\Security;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UsernameNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserProvider implements UserProviderInterface
{
    /** @var EntityManagerInterface */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public static function canonicalize(string $value): string
    {
        $encoding = mb_detect_encoding($value);

        return $encoding
            ? mb_convert_case($value, MB_CASE_LOWER, $encoding)
            : mb_convert_case($value, MB_CASE_LOWER);
    }

    public function loadUserByUsername($username)
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'usernameCanonical' => self::canonicalize((string) $username),
        ]);

        if (!$user instanceof User) {
            throw new UsernameNotFoundException(sprintf('Username "%s" does not exist.', (string) $username));
        }

        return $user;
    }

    public function refreshUser(UserInterface $user)
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Expected an instance of %s, but got "%s".', User::class, get_class($user)));
        }

        $reloadedUser = $this->entityManager->getRepository(User::class)->find($user->getId());
        if (!$reloadedUser instanceof User) {
            throw new UsernameNotFoundException(sprintf('User with ID "%s" could not be reloaded.', (string) $user->getId()));
        }

        return $reloadedUser;
    }

    public function supportsClass($class)
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }
}
