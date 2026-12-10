<?php

namespace AppBundle\Command;

use AppBundle\Entity\Comment;
use AppBundle\Entity\Review;
use AppBundle\Entity\Reviewcomment;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsCommand(name: 'app:user_summary')]
class UserSummaryCommand extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    private $router;

    public function __construct(EntityManagerInterface $entityManager, RouterInterface $router)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->router = $router;
    }

    protected function configure(): void
    {
        $this
        ->setName('app:user_summary')
        ->setDescription('Print out a summary of user decks, decklists, reviews, and comments.')
        ->addArgument(
            'username',
            InputArgument::REQUIRED,
            'Username to summarize.')
        ->addArgument(
            'url_prefix',
            InputArgument::OPTIONAL,
            'Username to summarize.',
            'https://netrunnerdb.com'
        )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $username = $input->getArgument('username');
        $url_prefix = $input->getArgument('url_prefix');
        $userEntity = $this->entityManager->getRepository(User::class);
        $user = $userEntity->findOneBy(['username' => $username]);
        if (!($user instanceof User)) {
            $output->writeln('Could not find user ' . $username);
            return 1;
        }

        $output-> writeln('===== User ==============');
        $output->writeln('User:');
        $output->writeln("  username: {$user->getUsername()}");
        $output->writeln("  email: {$user->getEmail()}");
        $output->writeln("  last_login: {$user->getLastLogin()->format('Y-m-d H:i:s')}");
        $output->writeln('===================');

        $output-> writeln('===== Decks =============');
        $decks = $user->getDecks();
        $output->writeln("  # decks: {$decks->count()}");
        foreach ($decks as $deck) {
          $output->writeln("   Deck {$deck->getId()}: {$deck->getName()}");
        }

        $output-> writeln('===== Decklists =========');
        $decklists = $user->getDeckLists();
        $output->writeln("  # decklists: {$decklists->count()}");

        $output-> writeln('===== Comments =========');
        $commentEntity = $this->entityManager->getRepository(Comment::class);
        $comments = $commentEntity->findBy(['author' => $user]);
        $num_comments = count($comments);
        $output->writeln("  # comments: {$num_comments}");
        foreach ($comments as $comment) {
            $decklist = $comment->getDecklist();
            $url = $this->router->generate('decklist_view', ['decklist_uuid' => $decklist->getUuid()]);
            $output->writeln("    Comment on {$decklist->getName()} ({$decklist->getUuid()}) {$url_prefix}{$url}\n{$comment->getText()}\n");
        }

        $output-> writeln('===== Reviews ===========');
        $reviews = $user->getReviews();
        $output->writeln("  # reviews: {$reviews->count()}");
        foreach ($reviews as $review) {
            $card = $review->getCard();
            $url = $this->router->generate('cards_zoom', ['card_code' => $card->getCode()]);
            $num_votes = count($review->getVotes());
            $output->writeln("    Review on {$card->getTitle()} ({$card->getCode()}) with {$num_votes} votes @ {$url_prefix}{$url}\n{$review->getText()}\n");
        }

        $output-> writeln('===== Review Comments ===');
        $reviewCommentEntity = $this->entityManager->getRepository(Reviewcomment::class);
        $reviewComments = $reviewCommentEntity->findBy(['author' => $user]);
        $num_reviewComments = count($reviewComments);
        $output->writeln("  # reviewComments: {$num_reviewComments}");
        foreach ($reviewComments as $reviewComment) {
            $card = $reviewComment->getReview()->getCard();
            $url = $this->router->generate('cards_zoom', ['card_code' => $card->getCode()]);
            $output->writeln("    Review comment on {$card->getTitle()} ({$card->getCode()}) {$url_prefix}{$url}\n{$reviewComment->getText()}\n");
        }

        $output->writeln("\n\n================================");
        $output->writeln("User Summary for {$username}:");
        $output->writeln("  username: {$user->getUsername()}");
        $output->writeln("  email: {$user->getEmail()}");
        $output->writeln("  last_login: {$user->getLastLogin()->format('Y-m-d H:i:s')}");
        $output->writeln("  # decks: {$decks->count()}");
        $output->writeln("  # decklists: {$decklists->count()}");
        $output->writeln("  # comments: {$num_comments}");
        $output->writeln("  # reviews: {$reviews->count()}");
        $output->writeln("  # reviewComments: {$num_reviewComments}");

        return 0;
    }
}
