<?php

namespace AppBundle\Service;

use AppBundle\Entity\Decklist;
use AppBundle\Entity\Moderation;
use AppBundle\Entity\Modflag;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Description of ModerationHelper
 *
 * @author cedric
 */
class ModerationHelper
{
    /** @var EntityManagerInterface $entityManager */
    private $entityManager;

    private MailerInterface $mailer;

    /** @var Environment $twig */
    private $twig;

    /** @var RouterInterface $router */
    private $router;

    /** @var LoggerInterface $logger */
    private $logger;

    public function __construct(EntityManagerInterface $entityManager, MailerInterface $mailer, Environment $twig, RouterInterface $router, LoggerInterface $logger)
    {
        $this->entityManager = $entityManager;
        $this->mailer = $mailer;
        $this->twig = $twig;
        $this->router = $router;
        $this->logger = $logger;
    }

    /**
     * @param int $moderationStatus
     * @return mixed
     */
    public function getLabel(int $moderationStatus)
    {
        static $labels = [
            'Published',
            'Restored',
            'Trashed',
            'Deleted',
        ];

        return $labels[$moderationStatus];
    }

    /**
     * @param User     $user
     * @param Decklist $decklist
     * @param int      $status
     * @param int|null $modflag_id
     */
    public function changeStatus(User $user, Decklist $decklist, int $status, ?int $modflag_id = null)
    {
        $previousStatus = $decklist->getModerationStatus();

        if (isset($modflag_id)) {
            $modflag = $this->entityManager->getRepository(Modflag::class)->find($modflag_id);
            if (!$modflag instanceof Modflag) {
                throw new \RuntimeException("Unknown modflag_id");
            }
            $decklist->setModflag($modflag);
        } else {
            if ($status != Decklist::MODERATION_DELETED && $status != Decklist::MODERATION_PUBLISHED && $status != Decklist::MODERATION_RESTORED) {
                throw new \RuntimeException("modflag_id required");
            }
        }

        $decklist->setModerationStatus($status);
        $this->sendEmail($decklist);

        $moderation = new Moderation();
        $moderation->setStatusBefore($previousStatus);
        $moderation->setStatusAfter($status);
        $moderation->setModerator($user);
        $moderation->setDecklist($decklist);
        $moderation->setDateCreation(new \DateTime);
        $this->entityManager->persist($moderation);
    }

    /**
     * @param Decklist $decklist
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function sendEmail(Decklist $decklist)
    {
        $status = $decklist->getModerationStatus();

        if ($status === Decklist::MODERATION_RESTORED) {
            return;
        }

        $name = "/Emails/decklist-moderation-$status.html.twig";

        $url = $this->router->generate(
            'decklist_view',
            [
                'decklist_uuid' => $decklist->getUuid(),
                'decklist_name' => $decklist->getPrettyname(),
            ],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $body = $this->twig->render(
            $name,
            [
                'username'      => $decklist->getUser()->getUsername(),
                'decklist_name' => $decklist->getName(),
                'url'           => $url,
                'reason'        => $decklist->getModflag() ? $decklist->getModflag()->getReason() : "Unknown",
            ]
        );
        $this->logger->debug($body);
        $message = (new Email())
            ->subject('Your decklist on NetrunnerDB')
            ->from(new Address('moderation@netrunnerdb.com', 'NetrunnerDB Moderation Team'))
            ->to((string) $decklist->getUser()->getEmail())
            ->html($body);

        $this->mailer->send($message);
    }
}
