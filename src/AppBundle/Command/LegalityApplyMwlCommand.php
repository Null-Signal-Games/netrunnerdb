<?php

namespace AppBundle\Command;

use AppBundle\Entity\Decklist;
use AppBundle\Entity\Mwl;
use AppBundle\Service\Judge;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use AppBundle\Entity\Legality;

#[AsCommand(name: 'app:legality:apply-mwl')]
class LegalityApplyMwlCommand extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    /** @var Judge $judge */
    private $judge;

    public function __construct(EntityManagerInterface $entityManager, Judge $judge)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->judge = $judge;
    }

    protected function configure(): void
    {
        $this
            ->setName('app:legality:apply-mwl')
            ->setDescription('Compute decklist legality for a MWL')
            ->addOption(
                'mwl_code',
                'm',
                InputOption::VALUE_OPTIONAL,
                'Code of the MWL. If not provided, the command will iterate over each item in the mwl table.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $mwlCodes = [];

        $mwl_code = $input->getOption('mwl_code');
        if ($mwl_code) {
            $mwl = $this->entityManager->getRepository(Mwl::class)->findOneBy(['code' => $mwl_code]);

            if (!$mwl instanceof Mwl) {
                throw new \Exception("MWL not found");
            }
            $mwlCodes[] = $mwl->getCode();
        } else {
            $mwlEntities = $this->entityManager->getRepository(Mwl::class)->findBy([]);
            foreach ($mwlEntities as $mwl) {
                $mwlCodes[] = $mwl->getCode();
            }
        }

        foreach ($mwlCodes as $mwlCode) {
            $mwl = $this->entityManager->getRepository(Mwl::class)->findOneBy(['code' => $mwlCode]);

            $output->writeln("<info>Applying legality for MWL $mwlCode...</info>");

            // Find all decklists that do not have a legality present for the given MWL.
            $countSql = "SELECT COUNT(id) FROM decklist WHERE id NOT IN (SELECT decklist_id FROM legality WHERE mwl_id = ?)";
            $count = (int) $this->entityManager->getConnection()->fetchOne($countSql, [$mwl->getId()]);
            $output->writeln("<comment>Found $count decklists to analyze</comment>");

            if (!$count) {
                continue;
            }


            $fetchDql = "SELECT id FROM decklist WHERE id NOT IN (SELECT decklist_id FROM legality WHERE mwl_id = ?)";
            $rows = $this->entityManager->getConnection()->fetchAllAssociative($fetchDql, [$mwl->getId()]);

            if (empty($rows)) {
                $output->writeln("Decklist id fetch returned no results");
                continue;
            }
            $progress = new ProgressBar($output, $count);
            $batchSize = 1000;
            $progress->setRedrawFrequency($batchSize);
            $progress->start();

            $i = 0;
            foreach ($rows as $row) {
                $decklist = $this->entityManager->getRepository(Decklist::class)->find($row['id']);
                $mwl = $this->entityManager->getRepository(Mwl::class)->findOneBy(['code' => $mwlCode]);
                $legality = new Legality();
                $legality->setDecklist($decklist);
                $legality->setMwl($mwl);
                $this->judge->computeLegality($legality);
                $this->entityManager->persist($legality);

                if (($i % $batchSize) === 0) {
                    $this->entityManager->flush();
                    $this->entityManager->clear();
                }

                $progress->advance();
                ++$i;
            }
            $progress->finish();
        }

        $output->writeln("\n<info>Done</info>");
        $this->entityManager->flush();

        return 0;
    }
}
