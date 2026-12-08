<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Enumerable;
use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\DataBuilder\DataBuilder;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Spatie\LaravelData\Contracts\BaseDataCollectable;

/**
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Stmt\ClassMethod>
 */
final readonly class DataBuilderReturnDtoRule implements Rule
{

    public const string IDENTIFIER = 'arch.dataBuilderReturnDto';

    private const string SPATIE_DATA_CLASS = 'Spatie\LaravelData\Data';

    private const array ALLOWED_ITERABLE_TYPES = [
        Enumerable::class,
        BaseDataCollectable::class,
        Paginator::class,
        CursorPaginator::class,
    ];

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * @param \PhpParser\Node\Stmt\ClassMethod $node
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (!$node->isPublic()
            || !$classReflection instanceof ClassReflection
            || !$classReflection->is(ArchDataBuilder::class)
            || $this->isSuppliedByDataBuilderTrait($scope)
        ) {
            return [];
        }

        $methodReflection = $classReflection->getMethod($node->name->toString(), $scope);
        $variant = ParametersAcceptorSelector::combineAcceptors($methodReflection->getVariants());

        if (!$this->isDisallowedIterable(TypeCombinator::removeNull($variant->getReturnType()))) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Data Builder class "%s" method %s() must not return an array or another iterable. '
                    . 'Use a DTO extending "%s", a Laravel collection, a data collection or a paginator instead.',
                    $classReflection->getName(),
                    $node->name->toString(),
                    self::SPATIE_DATA_CLASS,
                ),
            )
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }

    private function isDisallowedIterable(Type $returnType): bool
    {
        $allowedIterableType = TypeCombinator::union(
            ...array_map(static fn (string $className): Type => new ObjectType($className), self::ALLOWED_ITERABLE_TYPES),
        );

        return $returnType->isIterable()->yes() && !$allowedIterableType->isSuperTypeOf($returnType)->yes();
    }

    private function isSuppliedByDataBuilderTrait(Scope $scope): bool
    {
        return $scope->isInTrait() && $scope->getTraitReflection()->getName() === DataBuilder::class;
    }

}
