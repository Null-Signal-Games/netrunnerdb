<?php

namespace AppBundle\Controller;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Class UserMigrationController
 * @package AppBundle\Controller
 *
 * Provides JSON endpoints to power user migration to Keycloak.
 *
 * Requests are protected by a configured Bearer token.
 */
class UserMigrationController extends AbstractController
{
    /** @var EntityManagerInterface $entityManager */
    protected $entityManager;
    /** @var UserPasswordHasherInterface $passwordHasher */
    protected $passwordHasher;

    public function __construct(EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher)
    {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    /**
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAction(string $username, Request $request)
    {
        $errorResponse = $this->verifyRequest($request);

        if ($errorResponse > 0) {
            return new JsonResponse([], $errorResponse);
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if (!$user) {
            // User not found, return 404 Not Found
            return new JsonResponse([], Response::HTTP_NOT_FOUND);
        }

        // Things are good, so let's go find us a user.
        $data = [
            // Set to Null to force Keycloak to generate a new ID for the user.
            'id' => null,
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            // NRDB Classic does not have first/last name fields
            'firstName' => null,
            'lastName' => null,
            'enabled' => $user->isEnabled(),
            'emailVerified' => false,
            'attributes' => [
                'faction' => [$user->getFaction()],
                'legacy_id' => [$user->getId()],
            ],
            'requiredActions' => [
                'VERIFY_EMAIL',
                'UPDATE_PROFILE',
            ],
            // TODO(plural): Make role mappings for user types in NRDB Classic.
        ];

        // We found the user so return OK and the data!
        return new JsonResponse($data, Response::HTTP_OK);
    }

    public function postAction(string $username, Request $request)
    {
        $errorResponse = $this->verifyRequest($request);

        if ($errorResponse > 0) {
            return new JsonResponse([], $errorResponse);
        }

        // Make sure the request contains a password
        $requestJsonBody = $request->getContent();
        $requestContent = json_decode($requestJsonBody, true);
        if (!isset($requestContent['password']) || empty($requestContent['password'])) {
            return new JsonResponse([], Response::HTTP_BAD_REQUEST);
        }

        // Things are good, so let's go find us a user.
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if (!$user) {
            // User not found, return 404 Not Found
            return new JsonResponse([], Response::HTTP_NOT_FOUND);
        }

        // User was found, let's check their password
        if (!$this->passwordHasher->isPasswordValid($user, (string) $requestContent['password'])) {
            return new JsonResponse(['message' => 'Invalid password'], Response::HTTP_NOT_FOUND);
        }

        $data = [
            'username' => $user->getUsername(),
        ];

        return new JsonResponse($data, Response::HTTP_OK);
    }

    private function verifyRequest(Request $request): int {
        // Check for proper Bearer token, return 401 Unauthorized if missing or invalid.
        $authorizationHeader = $request->headers->get('Authorization');

        if (!$authorizationHeader || !str_starts_with($authorizationHeader, 'Bearer ')) {
            return Response::HTTP_UNAUTHORIZED;
        }
        // Remove "Bearer " prefix
        $token = substr($authorizationHeader, 7);
        // TODO(plural): Make the token a configurable parameter
        if ($token !== $this->getParameter('user_migration_token')) {
            return Response::HTTP_UNAUTHORIZED;
        }

        return 0;
    }
}
