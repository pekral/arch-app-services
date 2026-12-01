<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Support;

use Illuminate\Console\Command;
use Illuminate\Foundation\Console\Kernel;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Router;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

final readonly class EntryPointViolations
{

    public const string IDENTIFIER = 'arch.entryPointUsesAction';

    private const string ADVICE = 'Inject an Action and let it reach the Service or Model Manager. A Repository read is allowed.';

    private const string DYNAMIC_METHOD_NAME = '{dynamic}';

    private const array ENTRY_POINT_TYPES = [Controller::class, Command::class];

    private const array DEFAULT_ENTRY_POINT_NAMESPACES = ['App\Http\Controllers\\'];

    private const string ROUTE_CLOSURE = 'route closure';

    private const array ROUTE_REGISTRAR_TYPES = [Route::class, Router::class, RouteRegistrar::class, Artisan::class, Kernel::class];

    /**
     * @param list<string> $entryPointNamespaces
     */
    public function __construct(private array $entryPointNamespaces = [])
    {
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function forNode(Node $node, Scope $scope): array
    {
        $entryPoint = $this->findEntryPoint($node, $scope);

        if ($entryPoint === null) {
            return [];
        }

        return match (true) {
            $node instanceof Param => $this->injectionErrors($node, $scope, $entryPoint),
            $node instanceof Property => $this->propertyErrors($node, $scope, $entryPoint),
            $node instanceof MethodCall => $this->callErrors(
                $scope->getType($node->var),
                $this->methodName($node->name),
                $entryPoint,
                $node->getStartLine(),
            ),
            $node instanceof StaticCall => $this->callErrors(
                CallReceiverResolver::staticCallReceiver($node->class, $scope),
                $this->methodName($node->name),
                $entryPoint,
                $node->getStartLine(),
            ),
            $node instanceof Array_ => $this->arrayCallableErrors($node, $scope, $entryPoint),
            default => [],
        };
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function forCall(Type $receiverType, Node $methodName, Node $node, Scope $scope): array
    {
        $entryPoint = $this->findEntryPoint($node, $scope);

        return $entryPoint === null ? [] : $this->callErrors($receiverType, $this->methodName($methodName), $entryPoint, $node->getStartLine());
    }

    private function findEntryPoint(Node $node, Scope $scope): ?string
    {
        if ($this->isInRouteClosure($node, $scope)) {
            return self::ROUTE_CLOSURE;
        }

        $classReflection = $scope->getClassReflection();

        return $classReflection instanceof ClassReflection && $this->isEntryPointClass($classReflection) ? $classReflection->getName() : null;
    }

    private function isInRouteClosure(Node $node, Scope $scope): bool
    {
        if (!$node instanceof Param && !$scope->isInAnonymousFunction()) {
            return false;
        }

        return array_any(
            $scope->getFunctionCallStackWithParameters(),
            static fn (array $call): bool => $call[0] instanceof MethodReflection
                && array_any(self::ROUTE_REGISTRAR_TYPES, static fn (string $type): bool => $call[0]->getDeclaringClass()->is($type)),
        );
    }

    private function isEntryPointClass(ClassReflection $classReflection): bool
    {
        if (ArchitectureLayerMatcher::isArchitectureClass($classReflection)) {
            return false;
        }

        return array_any(self::ENTRY_POINT_TYPES, static fn (string $type): bool => $classReflection->is($type))
            || ActionClassMatcher::findNamespace($classReflection, [...self::DEFAULT_ENTRY_POINT_NAMESPACES, ...$this->entryPointNamespaces]) !== null;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function injectionErrors(Param $param, Scope $scope, string $entryPoint): array
    {
        if (!$param->type instanceof Node) {
            return [];
        }

        $layer = $this->describeLayer($scope->getFunctionType($param->type, isNullable: false, isVariadic: false));

        if ($layer === null) {
            return [];
        }

        return [
            $this->buildError(
                sprintf(
                    'Entry point %s must not depend on %s through the parameter $%s.',
                    $entryPoint,
                    $layer,
                    $param->var instanceof Variable && is_string($param->var->name) ? $param->var->name : '',
                ),
                $param->getStartLine(),
            ),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function propertyErrors(Property $node, Scope $scope, string $entryPoint): array
    {
        $classReflection = $scope->getClassReflection();
        $errors = [];

        foreach ($node->props as $property) {
            $propertyName = $property->name->toString();

            $layer = match (true) {
                !$classReflection instanceof ClassReflection => null,
                $node->isStatic() => $this->describeLayer($classReflection->getStaticProperty($propertyName)->getReadableType()),
                default => $this->describeLayer($classReflection->getInstanceProperty($propertyName, $scope)->getReadableType()),
            };

            if ($layer === null) {
                continue;
            }

            $errors[] = $this->buildError(
                sprintf('Entry point %s must not hold %s in the property $%s.', $entryPoint, $layer, $propertyName),
                $property->getStartLine(),
            );
        }

        return $errors;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function arrayCallableErrors(Array_ $node, Scope $scope, string $entryPoint): array
    {
        [$receiver, $method] = [...$node->items, null, null];

        if (!$receiver instanceof ArrayItem || !$method instanceof ArrayItem || !$method->value instanceof String_) {
            return [];
        }

        return $this->callErrors(
            $scope->getType($receiver->value)->getObjectTypeOrClassStringObjectType(),
            $method->value->value,
            $entryPoint,
            $node->getStartLine(),
        );
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function callErrors(Type $receiverType, string $methodName, string $entryPoint, int $line): array
    {
        $layer = $this->describeLayer($receiverType);

        if ($layer === null) {
            return [];
        }

        return [
            $this->buildError(sprintf('Entry point %s must not call %s() on %s.', $entryPoint, $methodName, $layer), $line),
        ];
    }

    private function methodName(Node $name): string
    {
        return $name instanceof Identifier ? $name->toString() : self::DYNAMIC_METHOD_NAME;
    }

    private function describeLayer(Type $type): ?string
    {
        foreach (TypeCombinator::removeNull($type)->getObjectClassReflections() as $reflection) {
            if (ArchitectureLayerMatcher::isServiceType($reflection)) {
                return sprintf('the Service %s', $reflection->getName());
            }

            if (ArchitectureLayerMatcher::isModelManagerType($reflection)) {
                return sprintf('the Model Manager %s', $reflection->getName());
            }
        }

        return null;
    }

    private function buildError(string $description, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($description . ' ' . self::ADVICE)
            ->identifier(self::IDENTIFIER)
            ->line($line)
            ->build();
    }

}
