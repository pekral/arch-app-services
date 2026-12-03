<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Support;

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

    public static function callerType(MethodCall|StaticCall $node, Scope $scope): Type
    {
        return $node instanceof MethodCall
            ? $scope->getType($node->var)
            : self::staticCallReceiver($node->class, $scope);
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
