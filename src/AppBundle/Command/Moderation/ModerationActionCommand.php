<?php

namespace AppBundle\Command\Moderation;

use AppBundle\Entity\Decklist;
use AppBundle\Entity\User;
use AppBundle\Service\ModerationHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;

#[AsCommand(name: 'app:moderation:action')]
class ModerationActionCommand extends Command
{
    /** @var InputInterface $input */
    private $input;

    /** @var OutputInterface $output */
    private $output;

    /** @var QuestionHelper */
    private $helper;

    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    /** @var ModerationHelper $moderationHelper */
    private $moderationHelper;

    public function __construct(EntityManagerInterface $entityManager, ModerationHelper $moderationHelper)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->moderationHelper = $moderationHelper;
    }

    protected function configure(): void
    {
        $this
            ->setName('app:moderation:action')
            ->setDescription('Changes the moderation status of a decklist');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->input = $input;
        $this->output = $output;

        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');
        $this->helper = $helper;

        /** @var User $user */
        $user = $this->entityManager->getRepository(User::class)->find(1);

        $decklistId = $this->helper->ask($input, $output, new Question('Please enter the id of the decklist: '));
        $decklist = $this->getDecklist($decklistId);

        $this->showStatus($decklist);

        $newStatus = $this->getNewStatus();
        $this->moderationHelper->changeStatus($user, $decklist, $newStatus);

        $this->entityManager->flush();
        $this->entityManager->refresh($decklist);

        $this->showStatus($decklist);

        return 0;
    }

    protected function showStatus(Decklist $decklist)
    {
        $this->output->writeln('<info>Decklist: ' . $decklist->getName() . '. Current moderation status: ' . $this->moderationHelper->getLabel($decklist->getModerationStatus()) . '</info>');
    }


    /**
     *
     * @return integer
     */
    protected function getNewStatus()
    {
        $choices = ['Published', 'Restored', 'Trashed', 'Deleted'];
        $question = new ChoiceQuestion(
            'Which status do you want to set on the decklist? ',
            $choices
        );
        $question->setErrorMessage('Status %s is invalid.');

        $answer = $this->helper->ask($this->input, $this->output, $question);

        return array_search($answer, $choices);
    }

    /**
     *
     * @param integer $decklistId
     * @return Decklist
     */
    protected function getDecklist(int $decklistId)
    {
        $decklist = $this->entityManager->getRepository(Decklist::class)->find($decklistId);
        if ($decklist instanceof Decklist) {
            return $decklist;
        }

        $this->output->writeln('<error>Not Found</error>');
        die;
    }
}
