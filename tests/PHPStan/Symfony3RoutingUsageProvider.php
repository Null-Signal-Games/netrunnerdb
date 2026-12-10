<?php declare(strict_types = 1);

namespace Tests\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use ReflectionMethod;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodRef;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodUsage;
use ShipMonk\PHPStan\DeadCode\Graph\UsageOrigin;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Yaml\Yaml;

/**
 * Marks Symfony YAML/attribute-routed controller actions and forward() targets as used.
 */
final class Symfony3RoutingUsageProvider extends ReflectionBasedMemberUsageProvider
{
    /** @var array<string, array<string, string>> class => [method => routeName] */
    private array $routedActions = [];

    /** @var array<string, true> controller file paths imported with type: attribute */
    private array $attributeControllerFiles = [];

    /**
     * @param list<string> $routingFiles
     */
    public function __construct(array $routingFiles)
    {
        foreach ($routingFiles as $file) {
            if (!is_file($file)) {
                continue;
            }

            $routes = Yaml::parseFile($file);
            if (!is_array($routes)) {
                continue;
            }

            foreach ($routes as $routeName => $config) {
                if (!is_array($config)) {
                    continue;
                }

                if (($config['type'] ?? null) === 'attribute' && isset($config['resource'])) {
                    $resolvedPath = realpath(dirname($file) . '/' . (string) $config['resource']);
                    if ($resolvedPath !== false) {
                        $this->attributeControllerFiles[$resolvedPath] = true;
                    }
                    continue;
                }

                $controller = $config['controller'] ?? $config['defaults']['_controller'] ?? null;
                if (is_string($controller)) {
                    $resolved = $this->resolveController($controller);
                    if ($resolved !== null) {
                        [$class, $method] = $resolved;
                        $this->routedActions[$class][$method] = (string) $routeName;
                    }
                }
            }
        }
    }

    public function getUsages(Node $node, Scope $scope): array
    {
        if ($node instanceof MethodCall) {
            return $this->getForwardUsages($node, $scope);
        }

        return parent::getUsages($node, $scope);
    }

    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        $className = $method->getDeclaringClass()->getName();
        $methodName = $method->getName();

        if (isset($this->routedActions[$className][$methodName])) {
            $routeName = $this->routedActions[$className][$methodName];

            return VirtualUsageData::withNote("Symfony route '{$routeName}'");
        }

        $fileName = $method->getDeclaringClass()->getFileName();
        if ($fileName !== false) {
            $realFile = realpath($fileName);
            if ($realFile !== false && isset($this->attributeControllerFiles[$realFile])) {
                if ($method->getAttributes(Route::class) !== []) {
                    return VirtualUsageData::withNote('Symfony #[Route] attribute');
                }
            }
        }

        return null;
    }

    /**
     * @return list<ClassMethodUsage>
     */
    private function getForwardUsages(MethodCall $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || $node->name->toString() !== 'forward') {
            return [];
        }

        $args = $node->getArgs();
        if (!isset($args[0])) {
            return [];
        }

        $usages = [];
        foreach ($scope->getType($args[0]->value)->getConstantStrings() as $constantString) {
            $resolved = $this->resolveController($constantString->getValue());
            if ($resolved !== null) {
                [$class, $method] = $resolved;
                $usages[] = new ClassMethodUsage(
                    UsageOrigin::createRegular($node, $scope),
                    new ClassMethodRef($class, $method, false)
                );
            }
        }

        if ($usages === [] && $args[0]->value instanceof Concat) {
            $concat = $args[0]->value;
            if ($concat->left instanceof ClassConstFetch && $concat->right instanceof String_) {
                $className = $concat->left->class instanceof Node\Name && $concat->left->class->toString() === 'self'
                    ? $scope->getClassReflection()?->getName()
                    : null;
                $suffix = $concat->right->value;
                if ($className !== null && str_starts_with($suffix, '::')) {
                    $usages[] = new ClassMethodUsage(
                        UsageOrigin::createRegular($node, $scope),
                        new ClassMethodRef($className, substr($suffix, 2), false)
                    );
                }
            }
        }

        return $usages;
    }

    /**
     * @return array{string, string}|null
     */
    private function resolveController(string $controller): ?array
    {
        if (strpos($controller, '::') !== false) {
            [$class, $method] = explode('::', $controller, 2);

            return [ltrim($class, '\\'), $method];
        }

        return null;
    }
}
