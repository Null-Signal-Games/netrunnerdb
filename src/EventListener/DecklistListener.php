<?php

namespace App\EventListener;

use App\Entity\Decklist;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Psr\Cache\CacheItemPoolInterface;

class DecklistListener
{
    private $cache;

    // Since public API requests will cache, even for items that don't exist,
    // we need to clear the cache if a missing decklist exists now.
    // Likewise, we need to return fresh data if the source decklist changes.
    public function __construct(CacheItemPoolInterface $cache)
    {
      $this->cache = $cache;
    }

    private function clearFromCache(object $entity): void {
      if (!$entity instanceof Decklist) {
        return;
      }
      $this->cache->deleteItem('public-api-decklist-' . $entity->getId());

      if ($entity->getUuid()) {
        $this->cache->deleteItem('public-api-decklist-' . $entity->getUuid());
      }
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
      $this->clearFromCache($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
      $this->clearFromCache($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
      $this->clearFromCache($args->getObject());
    }
}
