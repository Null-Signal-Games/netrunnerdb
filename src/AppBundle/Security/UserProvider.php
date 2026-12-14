<?php

namespace AppBundle\Security;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<User>
 */
class UserProvider implements UserProviderInterface
{
    private EntityManagerInterface $entityManager;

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

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'usernameCanonical' => self::canonicalize($identifier),
        ]);

        if (!$user instanceof User) {
            throw new UserNotFoundException(sprintf('Username "%s" does not exist.', $identifier));
        }

        return $user;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Expected an instance of %s, but got "%s".', User::class, $user::class));
        }

        $reloadedUser = $this->entityManager->getRepository(User::class)->find($user->getId());
        if (!$reloadedUser instanceof User) {
            throw new UserNotFoundException(sprintf('User with ID "%s" could not be reloaded.', (string) $user->getId()));
        }

        return $reloadedUser;
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class || is_subclass_of($class, User::class);
    }
}
