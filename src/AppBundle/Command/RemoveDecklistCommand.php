<?php

namespace AppBundle\Command;

use AppBundle\Entity\Decklist;
use AppBundle\Service\DecklistManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:delete-decklist')]
class RemoveDecklistCommand extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    /** @var DecklistManager $decklistManager */
    private $decklistManager;

    public function __construct(EntityManagerInterface $entityManager, DecklistManager $decklistManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->decklistManager = $decklistManager;
    }

    protected function configure(): void
    {
        $this
            ->setName('app:delete-decklist')
            ->setDescription('Remove one decklist')
            ->addArgument(
                'id',
                InputArgument::REQUIRED,
                'Id of the decklist'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $decklist_id = $input->getArgument('id');

        /** @var Decklist $decklist */
        $decklist = $this->entityManager->getRepository(Decklist::class)->find($decklist_id);

        $this->decklistManager->removeConstraints($decklist);
        $this->entityManager->remove($decklist);

        $this->entityManager->flush();

        $output->writeln("Done.");

        return 0;
    }
}
