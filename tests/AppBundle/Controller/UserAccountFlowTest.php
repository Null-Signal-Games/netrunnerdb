<?php declare(strict_types = 1);

namespace Tests\AppBundle\Controller;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Client;
use Symfony\Bundle\SwiftmailerBundle\DataCollector\MessageDataCollector;
use Symfony\Component\HttpKernel\Profiler\Profile;
use Tests\AppBundle\DataFixtures\UserFixtures;

class UserAccountFlowTest extends SmokeTestCase
{
    public function testRegistrationCreatesUserCanonicalizesFieldsAndLogsIn(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_registration_register')->form([
            'fos_user_registration_form[email]' => 'NewRunner@Example.org',
            'fos_user_registration_form[username]' => 'NewRunner',
            'fos_user_registration_form[plainPassword][first]' => 'SecretPass123!',
            'fos_user_registration_form[plainPassword][second]' => 'SecretPass123!',
        ]);
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/register/confirmed', $response->headers->get('Location'));

        $crawler = $client->followRedirect();
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('NewRunner', $crawler->filter('#main')->text());

        $crawler = $client->request('GET', '/profile/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('NewRunner', $crawler->filter('#main .fos_user_user_show')->text());

        $em = $this->getEntityManager($client);
        $em->clear();
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['usernameCanonical' => 'newrunner']);
        $this->assertInstanceOf(User::class, $user);
        $this->assertSame('NewRunner', $user->getUsername());
        $this->assertSame('newrunner', $user->getUsernameCanonical());
        $this->assertSame('NewRunner@Example.org', $user->getEmail());
        $this->assertSame('newrunner@example.org', $user->getEmailCanonical());
        $this->assertTrue($user->isEnabled());
        $this->assertNotEmpty($user->getSalt());
        $this->assertSame(88, strlen((string) $user->getPassword()));

        $client->request('GET', '/logout');
        $this->assertSame(302, $client->getResponse()->getStatusCode());

        $this->submitLoginForm($client, 'NewRunner', 'SecretPass123!');
        $this->assertSame(302, $client->getResponse()->getStatusCode());
        $this->assertSame('http://localhost/', $client->getResponse()->headers->get('Location'));

        $client->request('GET', '/profile/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
    }

    public function testRegistrationRejectsDuplicateUsernameAndEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_registration_register')->form([
            'fos_user_registration_form[email]' => UserFixtures::USER_PLURAL . '@example.org',
            'fos_user_registration_form[username]' => UserFixtures::USER_PLURAL,
            'fos_user_registration_form[plainPassword][first]' => 'SecretPass123!',
            'fos_user_registration_form[plainPassword][second]' => 'SecretPass123!',
        ]);
        $crawler = $client->submit($form);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertGreaterThan(0, $crawler->filter('#main form.fos_user_registration_register')->count());
        $this->assertStringContainsString('already used', $crawler->filter('#main')->text());
    }

    public function testRegistrationRejectsMismatchedPasswords(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/register/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_registration_register')->form([
            'fos_user_registration_form[email]' => 'mismatch@example.org',
            'fos_user_registration_form[username]' => 'MismatchRunner',
            'fos_user_registration_form[plainPassword][first]' => 'SecretPass123!',
            'fos_user_registration_form[plainPassword][second]' => 'DifferentPass456!',
        ]);
        $crawler = $client->submit($form);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertGreaterThan(0, $crawler->filter('#main form.fos_user_registration_register')->count());

        $em = $this->getEntityManager($client);
        $em->clear();
        $this->assertNull($em->getRepository(User::class)->findOneBy(['usernameCanonical' => 'mismatchrunner']));
    }

    public function testPasswordResetFullFlowByUsername(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/resetting/request');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_resetting_request')->form([
            'username' => UserFixtures::USER_SPIDERBRO,
        ]);

        $client->enableProfiler();
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(
            '/resetting/check-email?username=' . UserFixtures::USER_SPIDERBRO,
            $response->headers->get('Location')
        );

        $mailCollector = $this->getMailCollector($client);
        $this->assertSame(1, $mailCollector->getMessageCount());
        $messages = $mailCollector->getMessages();
        /** @var \Swift_Message $message */
        $message = $messages[0];
        $this->assertArrayHasKey(UserFixtures::USER_SPIDERBRO . '@example.org', $message->getTo());
        $emailBody = (string) $message->getBody();

        $crawler = $client->followRedirect();
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString('email has been sent', $crawler->filter('#main')->text());

        $em = $this->getEntityManager($client);
        $em->clear();
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['usernameCanonical' => UserFixtures::USER_SPIDERBRO]);
        $this->assertInstanceOf(User::class, $user);
        $token = $user->getConfirmationToken();
        $this->assertNotEmpty($token);
        $this->assertNotNull($user->getPasswordRequestedAt());
        $this->assertStringContainsString('/resetting/reset/' . $token, $emailBody);

        $crawler = $client->request('GET', '/resetting/reset/' . $token);
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $resetForm = $crawler->filter('#main form.fos_user_resetting_reset')->form([
            'fos_user_resetting_form[plainPassword][first]' => 'NewSecretPass456!',
            'fos_user_resetting_form[plainPassword][second]' => 'NewSecretPass456!',
        ]);
        $client->submit($resetForm);

        $resetResponse = $client->getResponse();
        $this->assertSame(302, $resetResponse->getStatusCode());
        $this->assertSame('/profile/', $resetResponse->headers->get('Location'));

        $crawler = $client->followRedirect();
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString(
            UserFixtures::USER_SPIDERBRO,
            $crawler->filter('#main .fos_user_user_show')->text()
        );

        $em = $this->getEntityManager($client);
        $em->clear();
        /** @var User|null $updatedUser */
        $updatedUser = $em->getRepository(User::class)->findOneBy(['usernameCanonical' => UserFixtures::USER_SPIDERBRO]);
        $this->assertInstanceOf(User::class, $updatedUser);
        $this->assertNull($updatedUser->getConfirmationToken());
        $this->assertNull($updatedUser->getPasswordRequestedAt());

        $client->request('GET', '/logout');
        $this->assertSame(302, $client->getResponse()->getStatusCode());

        $this->submitLoginForm($client, UserFixtures::USER_SPIDERBRO, 'password');
        $this->assertSame(302, $client->getResponse()->getStatusCode());
        $this->assertSame('http://localhost/login', $client->getResponse()->headers->get('Location'));

        $this->submitLoginForm($client, UserFixtures::USER_SPIDERBRO, 'NewSecretPass456!');
        $this->assertSame(302, $client->getResponse()->getStatusCode());
        $this->assertSame('http://localhost/', $client->getResponse()->headers->get('Location'));

        $client->request('GET', '/profile/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
    }

    public function testPasswordResetRequestWorksByMixedCaseEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/resetting/request');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_resetting_request')->form([
            'username' => 'JOSIE@EXAMPLE.ORG',
        ]);

        $client->enableProfiler();
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/resetting/check-email?username=JOSIE%40EXAMPLE.ORG', $response->headers->get('Location'));

        $mailCollector = $this->getMailCollector($client);
        $this->assertSame(1, $mailCollector->getMessageCount());
        $messages = $mailCollector->getMessages();
        /** @var \Swift_Message $message */
        $message = $messages[0];
        $this->assertArrayHasKey(UserFixtures::USER_JOSIE . '@example.org', $message->getTo());

        $em = $this->getEntityManager($client);
        $em->clear();
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['usernameCanonical' => UserFixtures::USER_JOSIE]);
        $this->assertInstanceOf(User::class, $user);
        $this->assertNotEmpty($user->getConfirmationToken());
    }

    public function testPasswordResetUnknownUsernameRedirectsWithoutSendingEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/resetting/request');
        $this->assertSame(200, $client->getResponse()->getStatusCode());

        $form = $crawler->filter('#main form.fos_user_resetting_request')->form([
            'username' => 'no-such-user-xyz',
        ]);

        $client->enableProfiler();
        $client->submit($form);

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/resetting/check-email?username=no-such-user-xyz', $response->headers->get('Location'));

        $mailCollector = $this->getMailCollector($client);
        $this->assertSame(0, $mailCollector->getMessageCount());
    }

    public function testPasswordResetInvalidTokenRedirectsToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/resetting/reset/nonexistent-token-12345');

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/login', $response->headers->get('Location'));
    }

    public function testPasswordResetExpiredTokenRedirectsToRequest(): void
    {
        $client = static::createClient();
        $em = $this->getEntityManager($client);
        /** @var User|null $user */
        $user = $em->getRepository(User::class)->findOneBy(['usernameCanonical' => UserFixtures::USER_EVIE]);
        $this->assertInstanceOf(User::class, $user);

        $user->setConfirmationToken('expired-test-token');
        $user->setPasswordRequestedAt(new \DateTime('-2 days'));
        $em->flush();
        $em->clear();

        $client->request('GET', '/resetting/reset/expired-test-token');

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/resetting/request', $response->headers->get('Location'));
    }

    public function testFormLoginIsCaseInsensitiveOnUsername(): void
    {
        $client = static::createClient();
        $this->submitLoginForm($client, strtoupper(UserFixtures::USER_PLURAL), 'password');

        $response = $client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('http://localhost/', $response->headers->get('Location'));

        $crawler = $client->request('GET', '/profile/');
        $this->assertSame(200, $client->getResponse()->getStatusCode());
        $this->assertStringContainsString(
            UserFixtures::USER_PLURAL,
            $crawler->filter('#main .fos_user_user_show')->text()
        );
    }

    private function getEntityManager(Client $client): EntityManagerInterface
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $client->getContainer()->get('doctrine.orm.entity_manager');

        return $entityManager;
    }

    private function getMailCollector(Client $client): MessageDataCollector
    {
        $profile = $client->getProfile();
        $this->assertInstanceOf(Profile::class, $profile);

        $collector = $profile->getCollector('swiftmailer');
        $this->assertInstanceOf(MessageDataCollector::class, $collector);

        return $collector;
    }
}
