<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

final class CallReceiverResolver
{

    /**
     * Type of the receiver of a method call, or of the class of a static call named by a plain name.
     * Any other node, and a static call on an expression, gives null.
     */
    public static function callerType(Node $node, Scope $scope): ?Type
    {
        if ($node instanceof MethodCall) {
            return $scope->getType($node->var);
        }

        if ($node instanceof StaticCall && $node->class instanceof Name) {
            return $scope->resolveTypeByName($node->class);
        }

        return null;
    }

    public static function staticCallReceiver(Name|Expr $class, Scope $scope): Type
    {
        return $class instanceof Name
            ? $scope->resolveTypeByName($class)
            : $scope->getType($class)->getObjectTypeOrClassStringObjectType();
    }

    /**
     * @param array<string, class-string> $facadesByLowercaseAlias
     */
    public static function resolveGlobalFacadeAlias(Type $receiverType, array $facadesByLowercaseAlias): Type
    {
        $classNames = $receiverType->getObjectClassNames();

        $isUserDefinedClass = array_any(
            $receiverType->getObjectClassReflections(),
            static fn (ClassReflection $receiver): bool => !$receiver->isBuiltin(),
        );

        if ($isUserDefinedClass || count($classNames) !== 1) {
            return $receiverType;
        }

        $facade = $facadesByLowercaseAlias[strtolower($classNames[0])] ?? null;

        return $facade === null ? $receiverType : new ObjectType($facade);
    }

}
