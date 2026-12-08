<?php

namespace AppBundle\Controller;

use AppBundle\Entity\User;
use AppBundle\Form\RegistrationType;
use AppBundle\Form\ResettingType;
use AppBundle\Security\UserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategyInterface;

class UserAccountController extends Controller
{
    private const RESET_TOKEN_TTL = 86400;

    /** @var EntityManagerInterface */
    private $entityManager;

    /** @var UserPasswordEncoderInterface */
    private $passwordEncoder;

    /** @var TokenStorageInterface */
    private $tokenStorage;

    /** @var SessionAuthenticationStrategyInterface */
    private $sessionStrategy;

    /** @var CsrfTokenManagerInterface */
    private $csrfTokenManager;

    /** @var \Swift_Mailer */
    private $mailer;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordEncoderInterface $passwordEncoder,
        TokenStorageInterface $tokenStorage,
        SessionAuthenticationStrategyInterface $sessionStrategy,
        CsrfTokenManagerInterface $csrfTokenManager,
        \Swift_Mailer $mailer
    ) {
        $this->entityManager = $entityManager;
        $this->passwordEncoder = $passwordEncoder;
        $this->tokenStorage = $tokenStorage;
        $this->sessionStrategy = $sessionStrategy;
        $this->csrfTokenManager = $csrfTokenManager;
        $this->mailer = $mailer;
    }

    public function loginAction(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('/User/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'csrf_token' => $this->csrfTokenManager->getToken('authenticate')->getValue(),
        ]);
    }

    public function checkAction(): Response
    {
        throw new \RuntimeException('You must configure the check path to be handled by the firewall using form_login in your security firewall configuration.');
    }

    public function logoutAction(): Response
    {
        throw new \RuntimeException('You must activate the logout in your security firewall configuration.');
    }

    public function profileShowAction(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('This user does not have access to this section.');
        }

        return $this->render('/User/profile_show.html.twig', [
            'user' => $user,
        ]);
    }

    public function registerAction(Request $request): Response
    {
        $form = $this->createForm(RegistrationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{email: string, username: string, plainPassword: string} $data */
            $data = $form->getData();
            $username = trim($data['username']);
            $email = trim($data['email']);
            $plainPassword = $data['plainPassword'];

            $usernameCanonical = UserProvider::canonicalize($username);
            $emailCanonical = UserProvider::canonicalize($email);

            $hasErrors = false;
            $repo = $this->entityManager->getRepository(User::class);
            if ($repo->findOneBy(['usernameCanonical' => $usernameCanonical]) !== null) {
                $form->get('username')->addError(new FormError('The username is already used.'));
                $hasErrors = true;
            }
            if ($repo->findOneBy(['emailCanonical' => $emailCanonical]) !== null) {
                $form->get('email')->addError(new FormError('The email is already used.'));
                $hasErrors = true;
            }

            if (!$hasErrors) {
                $user = new User();
                $user->setUsername($username);
                $user->setUsernameCanonical($usernameCanonical);
                $user->setEmail($email);
                $user->setEmailCanonical($emailCanonical);
                $user->setEnabled(true);
                $this->hashPassword($user, $plainPassword);

                $this->entityManager->persist($user);
                $this->entityManager->flush();

                $this->authenticateUser($request, $user);

                return $this->redirectToRoute('fos_user_registration_confirmed');
            }
        }

        return $this->render('/User/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    public function registrationConfirmedAction(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('This user does not have access to this section.');
        }

        $targetUrl = null;
        $session = $request->getSession();
        if ($session !== null && $session->has('_security.main.target_path')) {
            $targetUrl = $session->get('_security.main.target_path');
        }

        return $this->render('/User/register_confirmed.html.twig', [
            'user' => $user,
            'targetUrl' => $targetUrl,
        ]);
    }

    public function resetRequestAction(): Response
    {
        return $this->render('/User/reset_request.html.twig');
    }

    public function resetSendEmailAction(Request $request): Response
    {
        $rawUsername = $request->request->get('username');
        $username = is_scalar($rawUsername) ? (string) $rawUsername : '';
        $user = $this->findUserByUsernameOrEmail($username);

        if ($user instanceof User && !$this->isPasswordRequestNonExpired($user)) {
            if ($user->getConfirmationToken() === null) {
                $user->setConfirmationToken(rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='));
            }

            $confirmationUrl = $this->generateUrl(
                'fos_user_resetting_reset',
                ['token' => $user->getConfirmationToken()],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            $body = $this->renderView('/User/reset_email.txt.twig', [
                'user' => $user,
                'confirmationUrl' => $confirmationUrl,
            ]);

            $senderAddress = $this->getParameter('email_sender_address') ?: 'noreply@netrunnerdb.com';
            $senderName = $this->getParameter('email_sender_name') ?: 'NetrunnerDB';

            $message = \Swift_Message::newInstance()
                ->setSubject('Reset Password')
                ->setFrom($senderAddress, $senderName)
                ->setTo($user->getEmail())
                ->setBody($body, 'text/plain');
            $this->mailer->send($message);

            $user->setPasswordRequestedAt(new \DateTime());
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('fos_user_resetting_check_email', ['username' => $username]);
    }

    public function resetCheckEmailAction(Request $request): Response
    {
        $username = $request->query->get('username');
        if (empty($username)) {
            return $this->redirectToRoute('fos_user_resetting_request');
        }

        return $this->render('/User/reset_check_email.html.twig', [
            'tokenLifetime' => (int) ceil(self::RESET_TOKEN_TTL / 3600),
        ]);
    }

    public function resetPasswordAction(Request $request, string $token): Response
    {
        /** @var User|null $user */
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'confirmationToken' => $token,
        ]);

        if (!$user instanceof User) {
            return $this->redirectToRoute('fos_user_security_login');
        }

        if (!$this->isPasswordRequestNonExpired($user)) {
            return $this->redirectToRoute('fos_user_resetting_request');
        }

        $form = $this->createForm(ResettingType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{plainPassword: string} $data */
            $data = $form->getData();
            $this->hashPassword($user, $data['plainPassword']);
            $user->setConfirmationToken(null);
            $user->setPasswordRequestedAt(null);
            $user->setEnabled(true);
            $this->entityManager->flush();

            $this->authenticateUser($request, $user);

            return $this->redirectToRoute('fos_user_profile_show');
        }

        return $this->render('/User/reset.html.twig', [
            'token' => $token,
            'form' => $form->createView(),
        ]);
    }

    private function hashPassword(User $user, string $plainPassword): void
    {
        $salt = rtrim(str_replace('+', '.', base64_encode(random_bytes(32))), '=');
        $user->setSalt($salt);
        $user->setPassword($this->passwordEncoder->encodePassword($user, $plainPassword));
    }

    private function authenticateUser(Request $request, User $user): void
    {
        $token = new UsernamePasswordToken($user, null, 'main', $user->getRoles());
        $this->sessionStrategy->onAuthentication($request, $token);
        $this->tokenStorage->setToken($token);
    }

    private function isPasswordRequestNonExpired(User $user): bool
    {
        $requestedAt = $user->getPasswordRequestedAt();

        return $requestedAt instanceof \DateTime
            && ($requestedAt->getTimestamp() + self::RESET_TOKEN_TTL > time());
    }

    private function findUserByUsernameOrEmail(string $usernameOrEmail): ?User
    {
        $canonical = UserProvider::canonicalize(trim($usernameOrEmail));
        if ($canonical === '') {
            return null;
        }

        $repo = $this->entityManager->getRepository(User::class);
        if (strpos($canonical, '@') !== false) {
            /** @var User|null $byEmail */
            $byEmail = $repo->findOneBy(['emailCanonical' => $canonical]);
            if ($byEmail instanceof User) {
                return $byEmail;
            }
        }

        /** @var User|null $byUsername */
        $byUsername = $repo->findOneBy(['usernameCanonical' => $canonical]);

        return $byUsername instanceof User ? $byUsername : null;
    }
}
