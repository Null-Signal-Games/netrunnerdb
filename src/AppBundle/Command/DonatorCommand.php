<?php

namespace AppBundle\Command;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'app:donator')]
class DonatorCommand extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function configure(): void
    {
        $this
            ->setName('app:donator')
            ->setDescription('Add a donation to a user by email address or username')
            ->addArgument(
                'email',
                InputArgument::REQUIRED,
                'Email address or username of user'
            )
            ->addArgument(
                'type',
                InputArgument::REQUIRED,
                '"paypal" or "patreon"'
            )
            ->addArgument(
                'amount',
                InputArgument::REQUIRED,
                'Amount of donation in US dollars'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getArgument('email');
        $type = $input->getArgument('type');
        $amount = (float) $input->getArgument('amount');

        $repo = $this->entityManager->getRepository(User::class);
        /** @var User|null $user */
        $user = $repo->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            $user = $repo->findOneBy(['username' => $email]);
        }

        if ($type == 'patreon' or $type == 'paypal') {
            if ($user instanceof User) {
                if ($type == 'paypal') {
                    $user->setDonation((int) $amount + $user->getDonation());
                } else {
                    $user->setPatreonPledgeCents((int) round($amount * 100));
                }
                $this->entityManager->flush();
                $output->writeln(date('c') . " " . "Success");
            } else {
                $output->writeln(date('c') . " " . "Cannot find user [$email]");
            }
        } else {
            $output->writeln(date('c') . " " . "Invalid donation type [$type]: expected 'patreon' or 'paypal'");
        }

        return 0;
    }
}
