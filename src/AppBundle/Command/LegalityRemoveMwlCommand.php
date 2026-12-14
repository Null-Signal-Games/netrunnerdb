<?php

namespace AppBundle\Command;

use AppBundle\Entity\Deck;
use AppBundle\Entity\Mwl;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Description of RemoveMwlCommand
 *
 * @author Alsciende <alsciende@icloud.com>
 */
#[AsCommand(name: 'app:legality:remove-mwl')]
class LegalityRemoveMwlCommand extends Command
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
            ->setName('app:legality:remove-mwl')
            ->setDescription('Remove a MWL')
            ->addArgument(
                'mwl_code',
                InputArgument::REQUIRED,
                'Code of the MWL'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $mwl_code = $input->getArgument('mwl_code');
        $mwl = $this->entityManager->getRepository(Mwl::class)->findOneBy(['code' => $mwl_code]);
        if (!$mwl) {
            throw new \Exception("MWL not found");
        }

        /** @var Deck[] $list_deck */
        $list_deck = $this->entityManager->getRepository(Deck::class)->findBy([
            'mwl' => $mwl,
        ]);

        foreach ($list_deck as $deck) {
            $deck->setMwl(null);
        }

        $this->entityManager->flush();

        $this->entityManager->remove($mwl);

        $this->entityManager->flush();

        $output->writeln("Done.");

        return 0;
    }
}
