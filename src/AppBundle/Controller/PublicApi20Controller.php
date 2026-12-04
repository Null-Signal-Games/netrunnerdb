<?php

namespace AppBundle\Controller;

use AppBundle\Behavior\Entity\NormalizableInterface;
use AppBundle\Behavior\Entity\TimestampableInterface;
use AppBundle\Entity\Card;
use AppBundle\Entity\Comment;
use AppBundle\Entity\Cycle;
use AppBundle\Entity\Deck;
use AppBundle\Entity\Decklist;
use AppBundle\Entity\Faction;
use AppBundle\Entity\Mwl;
use AppBundle\Entity\Pack;
use AppBundle\Entity\Prebuilt;
use AppBundle\Entity\Review;
use AppBundle\Entity\Ruling;
use AppBundle\Entity\Side;
use DateTime;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use Nelmio\ApiDocBundle\Annotation\ApiDoc;
use Psr\Log\LoggerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\ParamConverter;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Cache\ItemInterface;

class PublicApi20Controller extends AbstractFOSRestController
{
    /** @var EntityManagerInterface $entityManager */
    protected $entityManager;
    protected $cache;
    protected $cardImageUrl;
    protected $shortCache;
    protected $logger;

    public function __construct(EntityManagerInterface $entityManager, AdapterInterface $cache, string $cardImageUrl, string $shortCache, LoggerInterface $logger)
    {
      $this->entityManager = $entityManager;
      $this->cache = $cache;
      $this->logger = $logger;
      $this->cardImageUrl = $cardImageUrl;
      $this->shortCache = $shortCache;
    }

    private function getSingleEntityFromCache(string $cachePrefix, $entityFunction, Request $request, array $additionalTopLevelProperties = []) {
      $cacheData = $this->cache->getItem($cachePrefix);
      $cacheDateUpdate = $this->cache->getItem($cachePrefix . '-date-update');
      $cacheCount = $this->cache->getItem($cachePrefix . '-count');

      if (!$cacheData->isHit()) {
        $entities = $entityFunction();
        $data = $entities ? $this->getEntityJson([$entities]) : [];
        $dateUpdate = $entities ? $this->getDateUpdateFromEntities([$entities]) : new DateTime();

        $cacheData->set($data);
        $cacheDateUpdate->set($dateUpdate);
        $cacheCount->set($entities ? 1 : 0);

        $this->cache->save($cacheData);
        $this->cache->save($cacheDateUpdate);
        $this->cache->save($cacheCount);
      }
      return $this->prepareResponseFromCache($cacheData->get(), $cacheCount->get(), $cacheDateUpdate->get(), $request, $additionalTopLevelProperties);
    }

    private function getFromCache(string $cachePrefix, $entityFunction, Request $request, array $additionalTopLevelProperties = []) {
      $cacheData = $this->cache->getItem($cachePrefix);
      $cacheDateUpdate = $this->cache->getItem($cachePrefix . '-date-update');
      $cacheCount = $this->cache->getItem($cachePrefix . '-count');

      if (!$cacheData->isHit()) {
        $entities = $entityFunction();
        $data = $this->getEntityJson($entities);
        $dateUpdate = $this->getDateUpdateFromEntities($entities);

        $cacheData->set($data);
        $cacheDateUpdate->set($dateUpdate);
        $cacheCount->set(count($entities));

        $this->cache->save($cacheData);
        $this->cache->save($cacheDateUpdate);
        $this->cache->save($cacheCount);
      }
      return $this->prepareResponseFromCache($cacheData->get(), $cacheCount->get(), $cacheDateUpdate->get(), $request, $additionalTopLevelProperties);
    }

    private function getDateUpdateFromEntities(array $entities) {
      return array_reduce($entities, function (?\DateTime $carry, TimestampableInterface $item) {
        if (!$carry || ($item->getDateUpdate() > $carry)) {
          return $item->getDateUpdate();
        } else {
          return $carry;
        }
      });
   }

    private function getEntityJson(array $entities) {
      return array_map(function (NormalizableInterface $entity) {
        return $entity->normalize();
      }, $entities);
    }

    private function prepareResponseFromCache($data, $count, $dateUpdate, Request $request, array $additionalTopLevelProperties = [])
    {
      $response = new JsonResponse();
      $response->headers->set('Access-Control-Allow-Origin', '*');
      $response->headers->set('Content-Type', 'application/json; charset=UTF-8');
      $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $response->setPublic();
      $response->setMaxAge($this->shortCache);

      $response->setLastModified($dateUpdate);
      if ($response->isNotModified($request)) {
        return $response;
      }

      $locale = $request->query->get('_locale');

      $content = $additionalTopLevelProperties;

      $content['data'] = $data;
      $content['total'] = $count;
      $content['success'] = $count == 0 ? false : true;
      $content['version_number'] = '2.0';
      $content['last_updated'] = $dateUpdate ? $dateUpdate->format('c') : null;

      $response->setData($content);

      return $response;
    }

    private function prepareResponse(array $entities, Request $request, array $additionalTopLevelProperties = [], ?\DateTime $dateUpdateFloor = null)
    {
      $response = new JsonResponse();
      $response->headers->set('Access-Control-Allow-Origin', '*');
      $response->headers->set('Content-Type', 'application/json; charset=UTF-8');
      $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $response->setPublic();
      $response->setMaxAge($this->shortCache);

      $dateUpdate = array_reduce($entities, function (?\DateTime $carry, TimestampableInterface $item) {
        if (!$carry || ($item->getDateUpdate() > $carry)) {
          return $item->getDateUpdate();
        } else {
          return $carry;
        }
      }, $dateUpdateFloor);

      $response->setLastModified($dateUpdate);
      if ($response->isNotModified($request)) {
        return $response;
      }

      $locale = $request->query->get('_locale');

      $content = $additionalTopLevelProperties;

      $content['data'] = array_map(function (NormalizableInterface $entity) {
        return $entity->normalize();
      }, $entities);

      $content['total'] = count($content['data']);
      $content['success'] = true;
      $content['version_number'] = '2.0';
      $content['last_updated'] = $dateUpdate ? $dateUpdate->format('c') : null;

      $response->setData($content);

      return $response;
    }

    private function prepareFailedResponse(string $msg)
    {
      $response = new JsonResponse();
      $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $response->setPrivate();

      $content = [ 'version_number' => '2.0' ];
      $content['success'] = false;
      $content['msg'] = $msg;

      $response->setData($content);

      return $response;
    }

    /**
     * Get a type
     *
     * @ApiDoc(
     *  section="Type",
     *  resource=true,
     *  description="Get one type",
     *  parameters={
     *  },
     * )
     */
    public function typeAction(string $type_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-type-" . $type_code, function() use ($type_code) {
        return $this->entityManager->getRepository(\AppBundle\Entity\Type::class)->findOneBy(['code' => $type_code]);
      }, $request);
    }

    /**
     * Get all the types
     *
     * @ApiDoc(
     *  section="Type",
     *  resource=true,
     *  description="Get all the types",
     *  parameters={
     *  },
     * )
     */
    public function typesAction(Request $request)
    {
      return $this->getFromCache("public-api-types", function() {
        return $this->entityManager->getRepository(\AppBundle\Entity\Type::class)->findAll();
      }, $request);
    }

    /**
     * Get a side
     *
     * @ApiDoc(
     *  section="Side",
     *  resource=true,
     *  description="Get one side",
     *  parameters={
     *  },
     * )
     */
    public function sideAction(string $side_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-side-" . $side_code, function() use ($side_code) {
        return $this->entityManager->getRepository(Side::class)->findOneBy(['code' => $side_code]);
      }, $request);
    }

    /**
     * Get all the sides
     *
     * @ApiDoc(
     *  section="Side",
     *  resource=true,
     *  description="Get all the sides",
     *  parameters={
     *  },
     * )
     */
    public function sidesAction(Request $request)
    {
      return $this->getFromCache("public-api-sides", function() {
        return $this->entityManager->getRepository(Side::class)->findAll();
      }, $request);
    }

    /**
     * Get a faction
     *
     * @ApiDoc(
     *  section="Faction",
     *  resource=true,
     *  description="Get one faction",
     *  parameters={
     *  },
     * )
     */
    public function factionAction(string $faction_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-faction-" . $faction_code, function() use ($faction_code) {
        return $this->entityManager->getRepository(Faction::class)->findOneBy(['code' => $faction_code]);
      }, $request);
    }

    /**
     * Get all the factions
     *
     * @ApiDoc(
     *  section="Faction",
     *  resource=true,
     *  description="Get all the factions",
     *  parameters={
     *  },
     * )
     */
    public function factionsAction(Request $request)
    {
      return $this->getFromCache("public-api-factions", function() {
        return $this->entityManager->getRepository(Faction::class)->findAll();
      }, $request);
    }

    /**
     * Get a cycle
     *
     * @ApiDoc(
     *  section="Cycle",
     *  resource=true,
     *  description="Get one cycle",
     *  parameters={
     *  },
     * )
     */
    public function cycleAction(string $cycle_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-cycle-" . $cycle_code, function() use ($cycle_code) {
        return $this->entityManager->getRepository(Cycle::class)->findOneBy(['code' => $cycle_code]);
      }, $request);
    }

    /**
     * Get all the cycles
     *
     * @ApiDoc(
     *  section="Cycle",
     *  resource=true,
     *  description="Get all the cycles",
     *  parameters={
     *  },
     * )
     */
    public function cyclesAction(Request $request)
    {
      return $this->getFromCache("public-api-cycles", function() {
        return $this->entityManager->getRepository(Cycle::class)->findAll();
      }, $request);
    }

    /**
     * Get a pack
     *
     * @ApiDoc(
     *  section="Pack",
     *  resource=true,
     *  description="Get one pack",
     *  parameters={
     *  },
     * )
     */
    public function packAction(string $pack_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-pack-" . $pack_code, function() use ($pack_code) {
        return $this->entityManager->getRepository(Pack::class)->findOneBy(['code' => $pack_code]);
      }, $request);
    }

    /**
     * Get all the packs as an array of JSON objects.
     *
     * @ApiDoc(
     *  section="Pack",
     *  resource=true,
     *  description="Get all the packs",
     *  parameters={
     *  },
     * )
     */
    public function packsAction(Request $request) {
      return $this->getFromCache("public-api-packs", function() {
        return $this->entityManager->getRepository(Pack::class)->findAll();
      }, $request);
    }

    /**
     * Get a card
     *
     * @ApiDoc(
     *  section="Card",
     *  resource=true,
     *  description="Get one card",
     *  parameters={
     *  },
     * )
     */
    public function cardAction(string $card_code, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-card-" . $card_code, function() use ($card_code) {
        return $this->entityManager->getRepository(Card::class)->findOneBy(['code' => $card_code]);
      }, $request, ['imageUrlTemplate' => rtrim($this->cardImageUrl, '/') . '/large/{code}.jpg']);
    }

    /**
     * Get all the cards as an array of JSON objects.
     *
     * @ApiDoc(
     *  section="Card",
     *  resource=true,
     *  description="Get all the cards",
     *  parameters={
     *  },
     * )
     */
    public function cardsAction(Request $request)
    {
      return $this->getFromCache("public-api-cards", function() {
        return $this->entityManager->getRepository(Card::class)->findAll();
      }, $request, ['imageUrlTemplate' => rtrim($this->cardImageUrl, '/') . '/large/{code}.jpg']);
    }

    /**
     * Get a decklist
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get one (published) decklist",
     *  parameters={
     *  },
     * )
     *
     */
    public function decklistByIdAction(int $decklist_id, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-decklist-" . $decklist_id, function() use ($decklist_id) {
        return $this->entityManager->getRepository(Decklist::class)->findOneBy(['id' => $decklist_id]);
      }, $request);
    }

    /**
     * Get a decklist by UUID
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get one (published) decklist",
     *  parameters={
     *  },
     * )
     *
     */
    public function decklistByUuidAction(string $decklist_uuid, Request $request)
    {
      return $this->getSingleEntityFromCache("public-api-decklist-" . $decklist_uuid, function() use ($decklist_uuid) {
        return $this->entityManager->getRepository(Decklist::class)->findOneBy(['uuid' => $decklist_uuid]);
      }, $request);
    }

    /**
     * Get all the decklists for a date
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get all the (published) decklists for a date",
     *  parameters={
     *  },
     * )
     */
    public function decklistsByDateAction(string $date, Request $request, EntityManagerInterface $entityManager)
    {
        // Not caching because this appears to be used only dozens of times per day.
        $date_from = new \DateTime($date);
        $date_to = clone($date_from);
        $date_to->modify('+1 day');

        $date_today = new \DateTime();
        if ($date_today < $date_from) {
          return $this->prepareFailedResponse("Date is in the future");
        }

        $qb = $entityManager->createQueryBuilder()->select('d')->from('AppBundle:Decklist', 'd');
        $qb->where($qb->expr()->between('d.dateCreation', ':date_from', ':date_to'));
        $qb->setParameter('date_from', $date_from, Type::DATETIME);
        $qb->setParameter('date_to', $date_to, Type::DATETIME);

        $data = $qb->getQuery()->execute();

        return $this->prepareResponse($data, $request);
    }

    /**
     * Get all comments for a decklist by id
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get all comments for a published decklist",
     *  parameters={
     *  },
     * )
     */
    public function commentsByDecklistAction(int $decklist_id, Request $request)
    {
        $decklist = $this->entityManager->getRepository(Decklist::class)->findOneBy(['id' => $decklist_id]);
        if (!$decklist) {
            return $this->prepareFailedResponse("Decklist not found");
        }
        return $this->commentsResponse($decklist, $request);
    }

    /**
     * Get all comments for a decklist by UUID
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get all comments for a published decklist",
     *  parameters={
     *  },
     * )
     */
    public function commentsByDecklistUuidAction(string $decklist_uuid, Request $request)
    {
        $decklist = $this->entityManager->getRepository(Decklist::class)->findOneBy(['uuid' => $decklist_uuid]);
        if (!$decklist) {
            return $this->prepareFailedResponse("Decklist not found");
        }
        return $this->commentsResponse($decklist, $request);
    }

    private function commentsResponse(Decklist $decklist, Request $request)
    {
        // Only expose comments for decklists the public decklist page would show
        // (published, restored, or trashed); deleted decklists are treated as not found.
        if (!in_array($decklist->getModerationStatus(), [
            Decklist::MODERATION_PUBLISHED,
            Decklist::MODERATION_RESTORED,
            Decklist::MODERATION_TRASHED,
        ], true)) {
            return $this->prepareFailedResponse("Decklist not found");
        }

        $comments = $this->entityManager->getRepository(Comment::class)->findBy(
            ['decklist' => $decklist],
            ['dateCreation' => 'ASC']
        );

        return $this->prepareResponse($comments, $request, [], $decklist->getDateUpdate());
    }

    /**
     * Get legalities for all decklists for a date
     *
     * @ApiDoc(
     *  section="Decklist",
     *  resource=true,
     *  description="Get all (published) decklist UUIDs with their MWL legalities for a date",
     *  parameters={
     *  },
     * )
     */
    public function decklistsLegalityAction(string $date, Request $request)
    {
        $date_from = new \DateTime($date);
        $date_to = clone($date_from);
        $date_to->modify('+1 day');

        $date_today = new \DateTime();
        if ($date_today < $date_from) {
          return $this->prepareFailedResponse("Date is in the future");
        }

        $sql = "SELECT d.uuid, m.code AS mwl_code, l.is_legal, d.date_update
                FROM decklist d
                LEFT JOIN legality l ON l.decklist_id = d.id
                LEFT JOIN mwl m ON m.id = l.mwl_id
                WHERE d.date_creation >= :date_from AND d.date_creation < :date_to
                ORDER BY d.id ASC";

        $stmt = $this->entityManager->getConnection()->prepare($sql);
        $stmt->bindValue('date_from', $date_from->format('Y-m-d 00:00:00'));
        $stmt->bindValue('date_to', $date_to->format('Y-m-d 00:00:00'));
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $decklists = [];
        /** @var \DateTime|null $maxDateUpdate */
        $maxDateUpdate = null;

        foreach ($rows as $row) {
            $uuid = $row['uuid'];
            if (!isset($decklists[$uuid])) {
                $decklists[$uuid] = [
                    'uuid' => $uuid,
                    'legalities' => (object)[],
                ];
            }

            if ($row['mwl_code'] !== null) {
                if (is_object($decklists[$uuid]['legalities'])) {
                    $decklists[$uuid]['legalities'] = [];
                }
                $decklists[$uuid]['legalities'][$row['mwl_code']] = (bool) $row['is_legal'];
            }

            if (!empty($row['date_update'])) {
                $dateUpdate = new \DateTime($row['date_update']);
                if ($maxDateUpdate === null || $dateUpdate > $maxDateUpdate) {
                    $maxDateUpdate = $dateUpdate;
                }
            }
        }

        $data = array_values($decklists);

        $response = new JsonResponse();
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Content-Type', 'application/json; charset=UTF-8');
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->setPublic();
        $response->setMaxAge($this->shortCache);

        $response->setLastModified($maxDateUpdate);
        if ($response->isNotModified($request)) {
            return $response;
        }

        $content = [
            'data' => $data,
            'total' => count($data),
            'success' => true,
            'version_number' => '2.0',
            'last_updated' => $maxDateUpdate ? $maxDateUpdate->format('c') : null,
        ];

        $response->setData($content);

        return $response;
    }

    /**
     * Get a deck
     *
     * @ApiDoc(
     *  section="Deck",
     *  resource=true,
     *  description="Get one (private, shared) deck",
     *  parameters={
     *  },
     * )
     *
     * @ParamConverter("deck", class="AppBundle:Deck", options={"id" = "deck_id"})
     */
    public function deckByIdAction(Deck $deck, Request $request)
    {
        // Not currently caching because this is currently very rarely used.
        if (!$deck->getUser()->getShareDecks()) {
          throw $this->createAccessDeniedException();
        }

        return $this->prepareResponse([$deck], $request);
    }

    /**
     * Get a deck by UUID
     *
     * @ApiDoc(
     *  section="Deck",
     *  resource=true,
     *  description="Get one (private, shared) deck",
     *  parameters={
     *  },
     * )
     *
     * @ParamConverter("deck", class="AppBundle:Deck", options={"mapping": {"deck_uuid": "uuid"}})
     */
    public function deckByUuidAction(Deck $deck, Request $request)
    {
        // Not currently caching because this is currently very rarely used.
        if (!$deck->getUser()->getShareDecks()) {
          throw $this->createAccessDeniedException();
        }

        return $this->prepareResponse([$deck], $request);
    }

    /**
     * Get all prebuilts
     *
     * @ApiDoc(
     *  section="Prebuilt",
     *  resource=true,
     *  description="Get all the prebuilts",
     *  parameters={
     *  },
     * )
     */
    public function prebuiltsAction(Request $request)
    {
      return $this->getFromCache("public-api-prebuilts", function() {
        return $this->entityManager->getRepository(Prebuilt::class)->findAll();
      }, $request);
    }

    /**
     * Get all MWL data
     *
     * @ApiDoc(
     *  section="MWL",
     *  resource=true,
     *  description="Get all the mwl data",
     *  parameters={
     *  },
     * )
     */
    public function mwlAction(Request $request)
    {
      return $this->getFromCache("public-api-mwl", function() {
        return $this->entityManager->getRepository(Mwl::class)->findAll();
      }, $request);
    }

    /**
     * Get all Review data
     *
     * @ApiDoc(
     *  section="Reviews",
     *  resource=true,
     *  description="Get all the reviews data by card title.",
     *  parameters={
     *  },
     * )
     */
    public function reviewsAction(Request $request)
    {
      $rulings = $this->entityManager->getRepository(Review::class)->findAll();

      $out = [];
      foreach($rulings as $r) {
        $comments = [];
        foreach($r->getComments() as $comment) {
          array_push($comments, [
            'user' => $comment->getAuthor()->getUsername(),
            'comment' => str_replace('\r', '', $comment->getText()),
            'date_create' => $comment->getDateCreation()->format('c'),
            'date_update' => $comment->getDateupdate()->format('c'),
          ]);
        }
        array_push($out, [
          'id' => $r->getId(),
          'title' => $r->getCard()->getTitle(),
          'user' => $r->getUser()->getUsername(),
          'ruling' => str_replace('\r', '', $r->getRawText()),
          'votes' => $r->getNbvotes(),
          'comments' => $comments,
          'date_create' => $r->getDateCreation()->format('c'),
          'date_update' => $r->getDateupdate()->format('c'),
        ]);
      }
      return $this->prepareResponseFromCache($out, count($out), new DateTime(), $request);
    }

    /**
     * Get all Ruling data
     *
     * @ApiDoc(
     *  section="Rulings",
     *  resource=true,
     *  description="Get all the ruling data by card title.",
     *  parameters={
     *  },
     * )
     */
    public function rulingsAction(Request $request)
    {
      $rulings = $this->entityManager->getRepository(Ruling::class)->findAll();

      $out = [];
      foreach($rulings as $r) {
        array_push($out, [
          'title' => $r->getCard()->getTitle(),
          'ruling' => str_replace('\r', '', $r->getRawText()),
          'date_update' => date_format($r->getDateUpdate(), 'Y-m-d'),
          'nsg_rules_team_verified' => $r->getNsgRulesTeamVerified()
        ]);
      }
      return $this->prepareResponseFromCache($out, count($out), new DateTime(), $request);
    }
}
