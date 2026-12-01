<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Support;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\DataBuilder\ArchDataBuilder;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

final class DataBuilderUsageDetector
{

    public const string IDENTIFIER = 'arch.noDataBuilderInLayer';

    private const string ADVICE = 'Build the payload in the Action and pass the ready data to the Model Manager, Service or Repository.';

    public static function isTargetLayer(ClassReflection $classReflection): bool
    {
        return ArchitectureLayerMatcher::isArchitectureClass($classReflection) && !$classReflection->is(ArchAction::class);
    }

    public static function isDataBuilderType(Type $type): bool
    {
        return array_any(
            TypeCombinator::removeNull($type)->getObjectClassReflections(),
            static fn (ClassReflection $classReflection): bool => $classReflection->is(ArchDataBuilder::class),
        );
    }

    /**
     * @param array<\PhpParser\Node\Stmt\ClassMethod> $methods
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public static function parameterErrors(array $methods, Scope $scope, string $className): array
    {
        $errors = [];

        foreach ($methods as $method) {
            foreach ($method->params as $param) {
                if ($param->type === null || !self::isDataBuilderType($scope->getFunctionType($param->type, isNullable: false, isVariadic: false))) {
                    continue;
                }

                $errors[] = self::buildError(
                    sprintf('Parameter $%s of %s::%s() is typed as a Data Builder.', self::parameterName($param), $className, $method->name->toString()),
                    $param->getStartLine(),
                );
            }
        }

        return $errors;
    }

    /**
     * @param array<\PhpParser\Node> $statements
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public static function instantiationErrors(array $statements, Scope $scope, string $className): array
    {
        $errors = [];

        foreach (new NodeFinder()->findInstanceOf($statements, New_::class) as $instantiation) {
            if (!$instantiation->class instanceof Name || !self::isDataBuilderType($scope->resolveTypeByName($instantiation->class))) {
                continue;
            }

            $errors[] = self::buildError(
                sprintf('%s instantiates a Data Builder with "new".', $className),
                $instantiation->getStartLine(),
            );
        }

        return $errors;
    }

    /**
     * The parameter and `new` errors of one trait method, judged in the context of the class that uses the trait.
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public static function traitMethodErrors(ClassMethod $method, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (!$scope->isInTrait() || !$classReflection instanceof ClassReflection || !self::isTargetLayer($classReflection)) {
            return [];
        }

        return [
            ...self::parameterErrors([$method], $scope, $classReflection->getName()),
            ...self::instantiationErrors([$method], $scope, $classReflection->getName()),
        ];
    }

    public static function buildError(
        string $description,
        int $line,
        ?ClassReflection $declaringTrait = null,
        string $usingClassName = '',
    ): IdentifierRuleError {
        $builder = RuleErrorBuilder::message($description . ' ' . self::ADVICE)
            ->identifier(self::IDENTIFIER)
            ->line($line);

        $traitFile = $declaringTrait?->getFileName();

        if ($traitFile !== null) {
            $builder->file($traitFile, sprintf('%s (in context of class %s)', $traitFile, $usingClassName));
        }

        return $builder->build();
    }

    private static function parameterName(Param $param): string
    {
        return $param->var instanceof Variable && is_string($param->var->name) ? $param->var->name : '';
    }

}
