<?php

namespace AppBundle\Command;

use AppBundle\Entity\Mwl;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'app:legality:active-mwl')]
class LegalityActiveMwlCommand extends Command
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
                ->setName('app:legality:active-mwl')
                ->setDescription('Checks to see if a new MWL becomes active')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTime();

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('m')
                ->from(Mwl::class, 'm')
                ->orderBy('m.dateStart', 'DESC');
        $query = $qb->getQuery();

        /** @var Mwl[] $list */
        $list = $query->getResult();

        if (!count($list)) {
            $output->writeln("<error>No MWL in database</error>");
            return 1;
        }

        $mwl = array_shift($list);
        if ($mwl->getActive() || $mwl->getDateStart() > $now) {
            $output->writeln("Nothing to do");
            return 0;
        }

        $mwl->setActive(true);
        $output->writeln($mwl->getName() . " set as ACTIVE");

        while ($mwl = array_shift($list)) {
            if ($mwl->getActive()) {
                $mwl->setActive(false);
                $output->writeln($mwl->getName() . " set as INACTIVE");
            }
        }

        $this->entityManager->flush();

        return 0;
    }
}
