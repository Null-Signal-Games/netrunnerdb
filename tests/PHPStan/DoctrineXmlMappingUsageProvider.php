<?php declare(strict_types = 1);

namespace Tests\PHPStan;

use ReflectionMethod;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;

/**
 * Marks Doctrine ORM properties and lifecycle callbacks defined in .orm.xml files as used.
 */
final class DoctrineXmlMappingUsageProvider extends ReflectionBasedMemberUsageProvider
{
    /** @var array<string, array<string, true>> class => [property => true] */
    private array $mappedProperties = [];

    /** @var array<string, array<string, true>> class => [method => true] */
    private array $lifecycleCallbacks = [];

    public function __construct(string $mappingDir)
    {
        $files = glob(rtrim($mappingDir, '/') . '/*.orm.xml');
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            $xml = @simplexml_load_file($file);
            if ($xml === false) {
                continue;
            }

            foreach (['entity', 'mapped-superclass'] as $entityTag) {
                foreach ($xml->{$entityTag} as $entity) {
                    $className = (string) $entity['name'];
                    if ($className === '') {
                        continue;
                    }

                    foreach (['id', 'field', 'embedded'] as $tag) {
                        foreach ($entity->{$tag} as $node) {
                            $propName = (string) $node['name'];
                            if ($propName !== '') {
                                $this->mappedProperties[$className][$propName] = true;
                            }
                        }
                    }

                    foreach (['one-to-one', 'many-to-one', 'one-to-many', 'many-to-many'] as $tag) {
                        foreach ($entity->{$tag} as $node) {
                            $propName = (string) $node['field'];
                            if ($propName !== '') {
                                $this->mappedProperties[$className][$propName] = true;
                            }
                        }
                    }

                    if (isset($entity->{'lifecycle-callbacks'})) {
                        foreach ($entity->{'lifecycle-callbacks'}->{'lifecycle-callback'} as $cb) {
                            $methodName = (string) $cb['method'];
                            if ($methodName !== '') {
                                $this->lifecycleCallbacks[$className][$methodName] = true;
                            }
                        }
                    }
                }
            }
        }
    }

    protected function shouldMarkPropertyAsRead(ReflectionProperty $property): ?VirtualUsageData
    {
        return $this->isMappedProperty($property)
            ? VirtualUsageData::withNote('Doctrine ORM XML mapped property')
            : null;
    }

    protected function shouldMarkPropertyAsWritten(ReflectionProperty $property): ?VirtualUsageData
    {
        return $this->isMappedProperty($property)
            ? VirtualUsageData::withNote('Doctrine ORM XML mapped property')
            : null;
    }

    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        $class = $method->getDeclaringClass()->getName();

        return isset($this->lifecycleCallbacks[$class][$method->getName()])
            ? VirtualUsageData::withNote('Doctrine ORM XML lifecycle callback')
            : null;
    }

    private function isMappedProperty(ReflectionProperty $property): bool
    {
        $class = $property->getDeclaringClass()->getName();

        return isset($this->mappedProperties[$class][$property->getName()]);
    }
}
