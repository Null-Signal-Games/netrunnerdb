<?php declare(strict_types = 1);

namespace Tests\PHPStan;

use ReflectionMethod;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;

/**
 * Marks Doctrine ORM XML-mapped properties, lifecycle callbacks, and mapped
 * entity accessors (get/set/is/has/add/remove) as used so "normal" Doctrine Entity classes don't get flagged as unused.
 * We are a-ok with the entity classes matching the database tables.  This setup *will* still flag any unused custom methods in the Entity classes.
 *
 * Shipmonk's built-in DoctrineUsageProvider only inspects PHP 8 #[ORM\*] attributes,
 * not .orm.xml mappings, so until we can finish teh upgrades we need something like this:
 * @see https://github.com/shipmonk-rnd/dead-code-detector/blob/0.15.1/src/Provider/DoctrineUsageProvider.php#L194-L207
 * @see https://github.com/shipmonk-rnd/dead-code-detector/blob/0.15.1/README.md#reflection-based-customization
 * @see https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/xml-mapping.html
 * @see https://twig.symfony.com/doc/2.x/templates.html#variables
 */
final class DoctrineXmlMappingUsageProvider extends ReflectionBasedMemberUsageProvider
{
    /** @var array<string, array<string, true>> class => [property => true] */
    private array $mappedProperties = [];

    /** @var array<string, array<string, true>> class => [normalizedProperty => true] */
    private array $normalizedProperties = [];

    /** @var array<string, array<string, true>> class => [normalizedCollection => true] */
    private array $normalizedCollections = [];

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
                                $this->normalizedProperties[$className][$this->normalizeName($propName)] = true;
                            }
                        }
                    }

                    foreach (['one-to-one', 'many-to-one'] as $tag) {
                        foreach ($entity->{$tag} as $node) {
                            $propName = (string) $node['field'];
                            if ($propName !== '') {
                                $this->mappedProperties[$className][$propName] = true;
                                $this->normalizedProperties[$className][$this->normalizeName($propName)] = true;
                            }
                        }
                    }

                    foreach (['one-to-many', 'many-to-many'] as $tag) {
                        foreach ($entity->{$tag} as $node) {
                            $propName = (string) $node['field'];
                            if ($propName !== '') {
                                $this->mappedProperties[$className][$propName] = true;
                                $normalized = $this->normalizeName($propName);
                                $this->normalizedProperties[$className][$normalized] = true;
                                $this->normalizedCollections[$className][$normalized] = true;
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
        $methodName = $method->getName();

        if (isset($this->lifecycleCallbacks[$class][$methodName])) {
            return VirtualUsageData::withNote('Doctrine ORM XML lifecycle callback');
        }

        if (!$method->isPublic()) {
            return null;
        }

        if (preg_match('/^(?:get|set|is|has)([A-Z].*)$/', $methodName, $matches) === 1) {
            $normalized = $this->normalizeName($matches[1]);
            if (isset($this->normalizedProperties[$class][$normalized])) {
                return VirtualUsageData::withNote('Doctrine ORM XML mapped property accessor');
            }
        }

        if (preg_match('/^(?:add|remove)([A-Z].*)$/', $methodName, $matches) === 1) {
            $base = $this->normalizeName($matches[1]);
            $candidates = [$base, $base . 's', $base . 'es'];
            if (substr($base, -1) === 'y') {
                $candidates[] = substr($base, 0, -1) . 'ies';
            }

            foreach ($candidates as $candidate) {
                if (isset($this->normalizedCollections[$class][$candidate])) {
                    return VirtualUsageData::withNote('Doctrine ORM XML mapped collection mutator');
                }
            }
        }

        return null;
    }

    private function normalizeName(string $name): string
    {
        return strtolower(str_replace('_', '', $name));
    }

    private function isMappedProperty(ReflectionProperty $property): bool
    {
        $class = $property->getDeclaringClass()->getName();

        return isset($this->mappedProperties[$class][$property->getName()]);
    }
}
