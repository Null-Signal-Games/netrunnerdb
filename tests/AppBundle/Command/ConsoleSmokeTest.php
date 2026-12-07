<?php declare(strict_types = 1);

namespace Tests\AppBundle\Command;

use AppBundle\Entity\Decklist;
use AppBundle\Entity\Mwl;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\AppBundle\DataFixtures\DecklistFixtures;
use Tests\AppBundle\DataFixtures\UserFixtures;

class ConsoleSmokeTest extends KernelTestCase
{
    private function createApplication(): Application
    {
        $kernel = self::bootKernel();

        return new Application($kernel);
    }

    public function testAllAppCommandsAreRegisteredAndListSucceeds(): void
    {
        $application = $this->createApplication();
        $registered = array_keys($application->all('app'));
        sort($registered);

        $expected = [
            'app:cleanup',
            'app:comment_only_user_summary',
            'app:commentize',
            'app:delete-decklist',
            'app:donator',
            'app:export:std',
            'app:highlight',
            'app:import:std',
            'app:legality:active-mwl',
            'app:legality:apply-mwl',
            'app:legality:decklists-limit',
            'app:legality:decklists-mwl',
            'app:legality:decklists-rotation',
            'app:legality:remove-mwl',
            'app:moderation:action',
            'app:moderation:log',
            'app:oauth-server:client:create',
            'app:rebirth',
            'app:spam_user_lockdown',
            'app:suggestions',
            'app:user_summary',
            'app:uuid:decklists',
            'app:uuid:decks',
        ];
        sort($expected);

        $this->assertSame($expected, $registered);

        $tester = new CommandTester($application->find('list'));
        $exitCode = $tester->execute([
            'command' => 'list',
            'namespace' => 'app',
        ]);

        $this->assertSame(0, $exitCode);
        $display = $tester->getDisplay();
        $this->assertStringContainsString('app:suggestions', $display);
        $this->assertStringContainsString('app:moderation:log', $display);
    }

    public function testUserSummaryCommand(): void
    {
        $application = $this->createApplication();
        $kernel = self::$kernel;
        $this->assertNotNull($kernel);

        /** @var EntityManagerInterface $em */
        $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
        $user = $em->getRepository(User::class)->findOneBy(['username' => UserFixtures::USER_PLURAL]);
        $this->assertInstanceOf(User::class, $user);

        $user->setLastLogin(new \DateTime('2025-01-15 12:00:00'));
        $em->flush();

        $tester = new CommandTester($application->find('app:user_summary'));
        $exitCode = $tester->execute(['username' => UserFixtures::USER_PLURAL]);

        $this->assertSame(0, $exitCode);
        $display = $tester->getDisplay();
        $this->assertStringContainsString('User Summary for plural:', $display);
        $this->assertStringContainsString('username: plural', $display);

        $missingExitCode = $tester->execute(['username' => 'no-such-user']);
        $this->assertSame(1, $missingExitCode);
        $this->assertStringContainsString('Could not find user no-such-user', $tester->getDisplay());
    }

    public function testCommentOnlyUserSummaryCommand(): void
    {
        $application = $this->createApplication();
        $tester = new CommandTester($application->find('app:comment_only_user_summary'));
        $exitCode = $tester->execute([]);

        $this->assertSame(0, $exitCode);
    }

    public function testModerationLogCommand(): void
    {
        $application = $this->createApplication();
        $tester = new CommandTester($application->find('app:moderation:log'));
        $exitCode = $tester->execute(['limit' => 5]);

        $this->assertSame(0, $exitCode);
        $display = $tester->getDisplay();
        $this->assertStringContainsString('Date', $display);
        $this->assertStringContainsString('Mod', $display);
        $this->assertStringContainsString('Before', $display);
        $this->assertStringContainsString('After', $display);
        $this->assertStringContainsString('Deck', $display);
    }

    public function testHighlightCommand(): void
    {
        $application = $this->createApplication();
        $kernel = self::$kernel;
        $this->assertNotNull($kernel);

        /** @var EntityManagerInterface $em */
        $em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
        $decklist = $em->getRepository(Decklist::class)->findOneBy(['uuid' => DecklistFixtures::DECKLIST_1_UUID]);
        $this->assertInstanceOf(Decklist::class, $decklist);

        $mwl = $em->getRepository(Mwl::class)->findOneBy([]);
        $this->assertInstanceOf(Mwl::class, $mwl);

        // DecklistFixtures does not specify any mwl but the command expects one.
        $decklist->setMwl($mwl);
        $em->flush();

        $tester = new CommandTester($application->find('app:highlight'));
        $exitCode = $tester->execute(['decklist_uuid' => DecklistFixtures::DECKLIST_1_UUID]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Success', $tester->getDisplay());
    }

    public function testLegalityCommands(): void
    {
        $application = $this->createApplication();

        $activeMwlTester = new CommandTester($application->find('app:legality:active-mwl'));
        $this->assertSame(0, $activeMwlTester->execute([]));

        $decklistsMwlTester = new CommandTester($application->find('app:legality:decklists-mwl'));
        $this->assertSame(0, $decklistsMwlTester->execute([]));
        $this->assertStringContainsString('Done', $decklistsMwlTester->getDisplay());
    }
}
