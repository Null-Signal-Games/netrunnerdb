<?php

namespace AppBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Description of LegalityDecklistsMwlCommand
 *
 * @author Alsciende <alsciende@icloud.com>
 */
#[AsCommand(name: 'app:legality:decklists-mwl')]
class LegalityDecklistsMwlCommand extends Command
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
                ->setName('app:legality:decklists-mwl')
                ->setDescription('Compute decklist legality regarding MWL')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sql = "UPDATE decklist d SET d.is_legal=0 WHERE d.is_legal=1"
                . " AND EXISTS(SELECT *"
                . " FROM legality l"
                . " JOIN mwl m ON m.id=l.mwl_id"
                . " WHERE m.active=1"
                . " AND l.is_legal=0"
                . " AND d.id=l.decklist_id)";

        $this->entityManager->getConnection()->executeStatement($sql);

        $output->writeln("<info>Done</info>");

        return 0;
    }
}
