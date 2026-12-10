<?php

namespace AppBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Update UUIDs for any decklists that are missing them. 
 *
 * @author Alsciende <alsciende@icloud.com>
 */
#[AsCommand(name: 'app:uuid:decklists')]
class SetDecklistsUuidCommand extends Command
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
                ->setName('app:uuid:decklists')
                ->setDescription('Set a UUID for any decklist missing it.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Construct a v4 UUID in SQL according to https://www.ietf.org/rfc/rfc4122.txt
        $sql = "UPDATE decklist "
            . "SET uuid = "
            . "LOWER(CONCAT("
            // start with random bits
            . "HEX(RANDOM_BYTES(4)), '-', "
            . "HEX(RANDOM_BYTES(2)), '-"
            // v4 has 0100 as the version indicator in bits 6 and 7 of the time_hi_and_version field, so always a 4 in hex.
            . "4', "
            // padded out by random bits.
            . "SUBSTR(HEX(RANDOM_BYTES(2)), 2, 3), '-', "
            . "CONCAT("
            // The spec says: Set bits 6 and 7 of the clock_seq_hi_and_reserved value to 10.
            // which means this next hex value is always one of 8,9,a,or b, which this next bit does in an ugly way.
            . "HEX(FLOOR(ASCII(RANDOM_BYTES(1)) / 64)+8), "
            // padded out by random bits.
            . "SUBSTR(HEX(RANDOM_BYTES(2)), 2, 3)), "
            // Close it out with more random bits.
            . "'-', HEX(RANDOM_BYTES(6))"
            . "))" // LOWER(CONCAT(
            // Only for decklists missing a UUID already.
            . " WHERE uuid IS NULL";

        $this->entityManager->getConnection()->executeStatement($sql);

        $output->writeln("<info>Done</info>");

        return 0;
    }
}
