<?php

namespace AppBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Description of LegalityDecklistsLimitCommand
 *
 * @author Alsciende <alsciende@icloud.com>
 */
#[AsCommand(name: 'app:legality:decklists-limit')]
class LegalityDecklistsLimitCommand extends Command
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
                ->setName('app:legality:decklists-limit')
                ->setDescription('Compute decklist legality regarding card limits')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sql = "UPDATE decklist d SET d.is_legal=0 WHERE d.is_legal=1"
                . " AND EXISTS(SELECT *"
                . " FROM decklistslot s"
                . " JOIN card c ON c.id=s.card_id"
                . " WHERE s.quantity>c.deck_limit"
                . " AND d.id=s.decklist_id)";

        $this->entityManager->getConnection()->executeStatement($sql);

        $output->writeln("<info>Done</info>");

        return 0;
    }
}
