<?php

namespace AppBundle\Command;

use AppBundle\Entity\Client;
use AppBundle\Service\OAuth2Manager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:oauth-server:client:create')]
class CreateClientCommand extends Command
{
    /** @var OAuth2Manager $oauth2Manager */
    private $oauth2Manager;

    public function __construct(OAuth2Manager $oauth2Manager)
    {
        parent::__construct();
        $this->oauth2Manager = $oauth2Manager;
    }

    protected function configure(): void
    {
        $this
            ->setName('app:oauth-server:client:create')
            ->setDescription('Creates a new client')
            ->addOption(
                'redirect-uri',
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Sets redirect uri for client. Use this option multiple times to set multiple redirect URIs.',
                null
            )
            ->addOption(
                'grant-type',
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Sets allowed grant type for client. Use this option multiple times to set multiple grant types..',
                null
            )
            ->addOption(
                'client-name',
                null,
                InputOption::VALUE_REQUIRED,
                'Sets the displayed name of the client',
                null
            )
            ->setHelp(
                <<<EOT
                    The <info>%command.name%</info>command creates a new client.

<info>php %command.full_name% [--redirect-uri=...] [--grant-type=...] name</info>

EOT
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $client = $this->oauth2Manager->createClient(
            (string) $input->getOption('client-name'),
            (array) $input->getOption('redirect-uri'),
            (array) $input->getOption('grant-type')
        );
        $output->writeln(
            sprintf(
                'Added a new client with public id <info>%s</info>, secret <info>%s</info>',
                $client->getPublicId(),
                $client->getSecret()
            )
        );

        return 0;
    }
}
