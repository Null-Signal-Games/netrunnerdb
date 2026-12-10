<?php

namespace AppBundle\Controller;

use AppBundle\Entity\Cycle;
use AppBundle\Entity\Faction;
use AppBundle\Entity\Mwl;
use AppBundle\Entity\Pack;
use AppBundle\Entity\Rotation;
use AppBundle\Entity\User;
use AppBundle\Service\CardsData;
use AppBundle\Service\TextProcessor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DefaultController extends AbstractController
{
    /**
     * @param EntityManagerInterface $entityManager
     * @return Response
     */
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function profileAction(EntityManagerInterface $entityManager)
    {
        /** @var User $user */
        $user = $this->getUser();

        $factions = $entityManager->getRepository(Faction::class)->findAll();
        /** @var Faction $faction */
        foreach ($factions as $i => $faction) {
            $factions[$i]->localizedName = $faction->getName();
        }

        return $this->render('/Default/private_profile.html.twig', [
            'user' => $user, 'factions' => $factions]);
    }

    /**
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function saveProfileAction(Request $request, EntityManagerInterface $entityManager)
    {
        /** @var User $user */
        $user = $this->getUser();

        $username = TextProcessor::sanitizeString($request->get('username'));
        if ($username !== $user->getUsername()) {
            $user_existing = $entityManager->getRepository(User::class)->findOneBy(['username' => $username]);

            if ($user_existing) {
                $this->addFlash('error', "Username $username is already taken.");

                return $this->redirect($this->generateUrl('user_profile'));
            }

            $user->setUsername($username);
        }

        $email = TextProcessor::sanitizeString($request->get('email'));
        if ($email !== $user->getEmail()) {
            $user->setEmail($email);
        }

        $resume = TextProcessor::sanitizeString($request->get('resume'));
        $faction_code = TextProcessor::sanitizeString($request->get('user_faction_code'));
        $notifAuthor = $request->get('notif_author') ? true : false;
        $notifCommenter = $request->get('notif_commenter') ? true : false;
        $notifMention = $request->get('notif_mention') ? true : false;
        $shareDecks = $request->get('share_decks') ? true : false;
        $autoloadImages = $request->get('autoload_images') ? true : false;
        $useNewSearch = $request->get('use_new_search') ? true : false;

        $user->setFaction($faction_code);
        $user->setResume($resume);
        $user->setNotifAuthor($notifAuthor);
        $user->setNotifCommenter($notifCommenter);
        $user->setNotifMention($notifMention);
        $user->setShareDecks($shareDecks);
        $user->setAutoloadImages($autoloadImages);
        $user->setUseNewSearch($useNewSearch);

        $entityManager->flush();

        $this->addFlash('notice', "Successfully saved your profile.");

        return $this->redirect($this->generateUrl('user_profile'));
    }

    /**
     * @param string                 $introduction
     * @param EntityManagerInterface $entityManager
     * @return JsonResponse
     */
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function validateIntroductionAction(string $introduction, EntityManagerInterface $entityManager)
    {
        /** @var User $user */
        $user = $this->getUser();
        $introductions = $user->getIntroductions();
        if (!$introductions) {
            $introductions = [];
        }
        $introductions[$introduction] = true;
        $user->setIntroductions($introductions);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
        ]);
    }

    /**
     * @param EntityManagerInterface $entityManager
     * @return JsonResponse
     */
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function resetIntroductionsAction(EntityManagerInterface $entityManager)
    {
        /** @var User $user */
        $user = $this->getUser();
        $user->setIntroductions(null);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
        ]);
    }

    /**
     * @return Response
     */
    public function aboutAction()
    {
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge($this->getParameter('long_cache'));

        return $this->render('/Default/about.html.twig', [
            "pagetitle" => "About NetrunnerDB",
        ], $response);
    }

    /**
     * @return Response
     */
    public function syntaxAction(EntityManagerInterface $entityManager, CardsData $cardsData)
    {
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge($this->getParameter('long_cache'));

        $banlists = $entityManager->getRepository(Mwl::class)->findBy([], ['dateStart' => 'DESC']);
        $rotations = $entityManager->getRepository(Rotation::class)->findBy([], ['dateStart' => 'DESC']);
        $cycles = $entityManager->getRepository(Cycle::class)->findBy([], ['position' => 'DESC']);
        $packs = $entityManager->getRepository(Pack::class)->findBy([], ['dateRelease' => 'DESC']);
        $cardAliases = $cardsData->getPrettyCardAliases();

        return $this->render('/Default/syntax.html.twig', [
            "pagetitle" => "Search Syntax Reference",
            "banlists" => $banlists,
            "rotations" => $rotations,
            "cycles" => $cycles,
            "packs" => $packs,
            "aliases" => $cardAliases,
        ], $response);
    }

    /**
     * @return Response
     */
    public function syntaxNewAction(EntityManagerInterface $entityManager, CardsData $cardsData)
    {
        $response = new Response();
        $response->setPublic();
        $response->setMaxAge($this->getParameter('long_cache'));

        $banlists = $entityManager->getRepository(Mwl::class)->findBy([], ['dateStart' => 'DESC']);
        $rotations = $entityManager->getRepository(Rotation::class)->findBy([], ['dateStart' => 'DESC']);
        $cycles = $entityManager->getRepository(Cycle::class)->findBy([], ['position' => 'DESC']);
        $packs = $entityManager->getRepository(Pack::class)->findBy([], ['dateRelease' => 'DESC']);
        $cardAliases = $cardsData->getPrettyCardAliases();

        return $this->render('/Default/syntax_new.html.twig', [
            "pagetitle" => "New Search Syntax Reference",
            "banlists" => $banlists,
            "rotations" => $rotations,
            "cycles" => $cycles,
            "packs" => $packs,
            "aliases" => $cardAliases,
        ], $response);
    }
}
