<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Illuminate\Broadcasting\AnonymousEvent;
use Illuminate\Bus\PendingBatch;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Queue\Queue as QueueContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable as JobDispatchable;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Bus\PendingChain;
use Illuminate\Foundation\Bus\PendingDispatch;
use Illuminate\Foundation\Events\Dispatchable as EventDispatchable;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pekral\Arch\PHPStan\Support\ArchitectureLayerMatcher;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Expr\CallLike>
 */
final readonly class NoDispatchInServicesRule implements Rule
{

    public const string IDENTIFIER = 'arch.noDispatchInService';

    private const string ADVICE = 'Move the orchestration into an Action and keep the Service method to one read or one write.';

    private const array DISPATCH_HELPERS = ['dispatch', 'dispatch_sync', 'event', 'broadcast'];

    private const array BUS_METHODS = ['dispatch', 'dispatchsync', 'dispatchnow', 'dispatchafterresponse', 'dispatchtoqueue', 'bulk'];

    private const array EVENT_METHODS = ['dispatch', 'until', 'flush'];

    private const array QUEUE_METHODS = ['push', 'pushon', 'pushraw', 'later', 'lateron', 'bulk'];

    private const array BROADCAST_METHODS = ['broadcast', 'event', 'queue'];

    private const array PENDING_CHAIN_METHODS = ['dispatch', 'dispatchif', 'dispatchunless'];

    private const array PENDING_BATCH_METHODS = ['dispatch', 'dispatchif', 'dispatchunless', 'dispatchafterresponse'];

    private const array ANONYMOUS_BROADCAST_METHODS = ['send', 'sendnow'];

    private const array DISPATCHES_JOBS_METHODS = ['dispatch', 'dispatchsync'];

    private const array DISPATCHING_METHODS_BY_TYPE = [
        AnonymousEvent::class => self::ANONYMOUS_BROADCAST_METHODS,
        Broadcast::class => self::BROADCAST_METHODS,
        Bus::class => self::BUS_METHODS,
        BusDispatcher::class => self::BUS_METHODS,
        Event::class => self::EVENT_METHODS,
        EventDispatcher::class => self::EVENT_METHODS,
        PendingBatch::class => self::PENDING_BATCH_METHODS,
        PendingChain::class => self::PENDING_CHAIN_METHODS,
        Queue::class => self::QUEUE_METHODS,
        QueueContract::class => self::QUEUE_METHODS,
    ];

    private const array GLOBAL_FACADE_ALIASES = [
        'broadcast' => Broadcast::class,
        'bus' => Bus::class,
        'event' => Event::class,
        'queue' => Queue::class,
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
            $node instanceof MethodCall => $this->describeMethodCall($node, $scope),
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

        $receiverType = $this->resolveGlobalFacadeAlias(
            $node->class instanceof Name
                ? $scope->resolveTypeByName($node->class)
                : $scope->getType($node->class)->getObjectTypeOrClassStringObjectType(),
        );

        return $this->describeKnownDispatcherCall($receiverType, $node->name)
            ?? $this->describeJobStaticCall($receiverType, $node->name);
    }

    private function describeMethodCall(MethodCall $node, Scope $scope): ?string
    {
        if (!$node->name instanceof Identifier) {
            return null;
        }

        $receiverType = $scope->getType($node->var);

        return $this->describeKnownDispatcherCall($receiverType, $node->name)
            ?? $this->describeDispatchesJobsCall($receiverType, $node->name);
    }

    private function describeKnownDispatcherCall(Type $receiverType, Identifier $method): ?string
    {
        foreach (self::DISPATCHING_METHODS_BY_TYPE as $dispatcherType => $methods) {
            if (new ObjectType($dispatcherType)->isSuperTypeOf($receiverType)->yes() && in_array($method->toLowerString(), $methods, strict: true)) {
                return sprintf('%s::%s()', $dispatcherType, $method->toString());
            }
        }

        return null;
    }

    private function describeDispatchesJobsCall(Type $receiverType, Identifier $method): ?string
    {
        $usesDispatchesJobs = array_any(
            $receiverType->getObjectClassReflections(),
            static fn (ClassReflection $receiver): bool => array_key_exists(DispatchesJobs::class, $receiver->getTraits(recursive: true)),
        );

        if (!$usesDispatchesJobs || !in_array($method->toLowerString(), self::DISPATCHES_JOBS_METHODS, strict: true)) {
            return null;
        }

        return sprintf('%s::%s()', DispatchesJobs::class, $method->toString());
    }

    private function describeJobStaticCall(Type $receiverType, Identifier $method): ?string
    {
        if (!str_starts_with($method->toLowerString(), self::DISPATCH_METHOD_PREFIX)) {
            return null;
        }

        foreach ($receiverType->getObjectClassReflections() as $receiver) {
            if ($this->isDispatchableClass($receiver)) {
                return sprintf('%s::%s()', $receiver->getName(), $method->toString());
            }
        }

        return null;
    }

    private function resolveGlobalFacadeAlias(Type $receiverType): Type
    {
        $classNames = $receiverType->getObjectClassNames();

        $isUserDefinedClass = array_any(
            $receiverType->getObjectClassReflections(),
            static fn (ClassReflection $receiver): bool => !$receiver->isBuiltin(),
        );

        if ($isUserDefinedClass || count($classNames) !== 1) {
            return $receiverType;
        }

        $facade = self::GLOBAL_FACADE_ALIASES[strtolower($classNames[0])] ?? null;

        return $facade === null ? $receiverType : new ObjectType($facade);
    }

    private function isDispatchableClass(ClassReflection $classReflection): bool
    {
        if ($classReflection->is(ShouldQueue::class)) {
            return true;
        }

        $usedTraits = $classReflection->getTraits(recursive: true);

        return array_any(self::DISPATCHABLE_TRAITS, static fn (string $trait): bool => array_key_exists($trait, $usedTraits));
    }

}
