<?php

namespace AppBundle\Command;

use AppBundle\Entity\Decklist;
use AppBundle\Entity\Rotation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use AppBundle\Service\RotationService;

/**
 *
 * @author Alsciende <alsciende@icloud.com>
 */
#[AsCommand(name: 'app:legality:decklists-rotation')]
class LegalityDecklistsRotationCommand extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;
    
    /** @var RotationService $rotationService */
    private $rotationService;

    public function __construct(EntityManagerInterface $entityManager, RotationService $rotationService)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->rotationService = $rotationService;
    }

    protected function configure(): void
    {
        $this
                ->setName('app:legality:decklists-rotation')
                ->setDescription('Compute decklist legality regarding rotations')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $sql = "UPDATE decklist d
            JOIN decklistslot s ON d.id = s.decklist_id
            JOIN card c ON s.card_id = c.id
            JOIN pack p ON c.pack_id = p.id
            JOIN cycle y ON p.cycle_id = y.id
            SET d.is_legal = 1
            WHERE d.is_legal = 0
            AND y.rotated = 1
            AND EXISTS (
                SELECT *
                FROM card nc
                JOIN pack np ON nc.pack_id = np.id
                JOIN cycle ny ON np.cycle_id = ny.id
                WHERE nc.id <> c.id
                AND nc.title = c.title
                AND np.id >= p.id
                AND ny.rotated = 0);";

        $this->entityManager->getConnection()->executeStatement($sql);
        
        $rotations = $this->entityManager->getRepository(Rotation::class)->findBy([], ["dateStart" => "DESC"]);
        $decklists = $this->entityManager->getRepository(Decklist::class)->findBy([]);
        
        foreach ($rotations as $rotation) {
            $output->writeln("checking " . $rotation->getName());
            
            foreach ($decklists as $decklist) {
                $confirm = $this->rotationService->isRotationCompatible($decklist, $rotation);
                
                $oldId = null;
                if ($decklist->getRotation()) {
                    $oldId = $decklist->getRotation()->getId();
                }
                
                if ($confirm && $oldId !== $rotation->getId()) {
                    $output->writeln("  updating decklist " . $decklist->getId());
                    $decklist->setRotation($rotation);
                }
            }
        }
        $this->entityManager->flush();

        $output->writeln("<info>Done</info>");

        return 0;
    }
}
