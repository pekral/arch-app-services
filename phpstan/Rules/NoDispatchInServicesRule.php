<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable as JobDispatchable;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Foundation\Events\Dispatchable as EventDispatchable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\PHPStan\Support\ArchitectureLayerMatcher;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Forbids a job or event dispatch inside a Service (a class that extends `BaseModelService` or implements
 * `ArchService`). A Service combines a Repository (reads) with a Model Manager (writes); the orchestration
 * of a business operation, including its side effects, belongs to an Action.
 *
 * Reported constructs: the helpers `dispatch()`, `dispatch_sync()`, `event()` and `broadcast()`; the facade
 * calls `Bus::dispatch*()`, `Event::dispatch*()` and `Queue::push*()`; a static `dispatch*()` call on a
 * class that implements `ShouldQueue` or uses a `Dispatchable` trait; and the creation of a `PendingDispatch`.
 * The same constructs in an Action, a Job or any class outside the architecture layers are not reported.
 *
 * A legitimate exception is silenced with PHPStan's standard `ignoreErrors` on the identifier
 * `arch.noDispatchInService`, scoped to the file.
 *
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Expr\CallLike>
 */
final readonly class NoDispatchInServicesRule implements Rule
{

    public const string IDENTIFIER = 'arch.noDispatchInService';

    private const string ADVICE = 'Move the orchestration into an Action and keep the Service method to one read or one write.';

    private const array DISPATCH_HELPERS = ['dispatch', 'dispatch_sync', 'event', 'broadcast'];

    private const array FACADE_DISPATCH_METHOD_PREFIXES = [
        Bus::class => 'dispatch',
        Event::class => 'dispatch',
        Queue::class => 'push',
    ];

    private const string DISPATCH_METHOD_PREFIX = 'dispatch';

    private const array DISPATCHABLE_TRAITS = [JobDispatchable::class, EventDispatchable::class];

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @param \PhpParser\Node\Expr\CallLike $node
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (!$classReflection instanceof ClassReflection || !ArchitectureLayerMatcher::isService($classReflection)) {
            return [];
        }

        $dispatch = $this->describeDispatch($node, $scope);

        if ($dispatch === null) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Service %s must not dispatch a job or event with %s. %s',
                    $classReflection->getName(),
                    $dispatch,
                    self::ADVICE,
                ),
            )
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }

    private function describeDispatch(CallLike $node, Scope $scope): ?string
    {
        return match (true) {
            $node instanceof FuncCall => $this->describeHelperCall($node),
            $node instanceof StaticCall => $this->describeStaticCall($node, $scope),
            $node instanceof New_ => $this->describePendingDispatch($node, $scope),
            default => null,
        };
    }

    private function describeHelperCall(FuncCall $node): ?string
    {
        if (!$node->name instanceof Name || !in_array($node->name->toLowerString(), self::DISPATCH_HELPERS, strict: true)) {
            return null;
        }

        return sprintf('%s()', $node->name->toLowerString());
    }

    private function describePendingDispatch(New_ $node, Scope $scope): ?string
    {
        if (!new ObjectType(PendingDispatch::class)->isSuperTypeOf($scope->getType($node))->yes()) {
            return null;
        }

        return 'new PendingDispatch';
    }

    private function describeStaticCall(StaticCall $node, Scope $scope): ?string
    {
        if (!$node->name instanceof Identifier) {
            return null;
        }

        $methodName = $node->name->toLowerString();

        foreach ($this->receiverClasses($node, $scope) as $receiver) {
            if ($this->isDispatchingCall($receiver, $methodName)) {
                return sprintf('%s::%s()', $receiver->getName(), $node->name->toString());
            }
        }

        return null;
    }

    /**
     * @return list<\PHPStan\Reflection\ClassReflection>
     */
    private function receiverClasses(StaticCall $node, Scope $scope): array
    {
        $receiverType = $node->class instanceof Name
            ? $scope->resolveTypeByName($node->class)
            : $scope->getType($node->class)->getObjectTypeOrClassStringObjectType();

        return array_values($receiverType->getObjectClassReflections());
    }

    private function isDispatchingCall(ClassReflection $receiver, string $methodName): bool
    {
        foreach (self::FACADE_DISPATCH_METHOD_PREFIXES as $facade => $prefix) {
            if ($receiver->is($facade)) {
                return str_starts_with($methodName, $prefix);
            }
        }

        return str_starts_with($methodName, self::DISPATCH_METHOD_PREFIX) && $this->isDispatchableClass($receiver);
    }

    private function isDispatchableClass(ClassReflection $classReflection): bool
    {
        if ($classReflection->is(ShouldQueue::class)) {
            return true;
        }

        for ($current = $classReflection; $current instanceof ClassReflection; $current = $current->getParentClass()) {
            $usedTraits = $current->getTraits(recursive: true);

            if (array_any(self::DISPATCHABLE_TRAITS, static fn (string $trait): bool => array_key_exists($trait, $usedTraits))) {
                return true;
            }
        }

        return false;
    }

}
