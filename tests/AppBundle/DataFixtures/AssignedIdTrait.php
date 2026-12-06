<?php declare(strict_types = 1);

namespace Tests\AppBundle\DataFixtures;

use Doctrine\ORM\Id\AssignedGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;

// Allow our test fixtures to specify ids that in production would be auto-assigned by the DB.
trait AssignedIdTrait
{
    /**
     * @template T of object
     * @param class-string<T> $entityClass
     * @param callable(ClassMetadata<T>): void $callback
     */
    protected function withAssignedIds(ObjectManager $manager, string $entityClass, callable $callback): void
    {
        /** @var ClassMetadata<T> $metadata */
        $metadata = $manager->getClassMetadata($entityClass);
        $originalType = $metadata->generatorType;
        $originalGenerator = $metadata->idGenerator;

        $metadata->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_NONE);
        $metadata->setIdGenerator(new AssignedGenerator());

        try {
            $callback($metadata);
        } finally {
            $metadata->setIdGeneratorType($originalType);
            $metadata->setIdGenerator($originalGenerator);
        }
    }
}
