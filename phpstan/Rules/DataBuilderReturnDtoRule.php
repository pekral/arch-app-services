<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\DataBuilder\DataBuilder;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\TypeCombinator;

/**
 * Enforces that a public method of a Data Builder never returns a raw array.
 * Structured data returned from a Data Builder must be wrapped in a DTO
 * (a class extending Spatie\LaravelData\Data).
 *
 * A Data Builder is a class that implements ArchDataBuilder. The array-returning build() method that the
 * DataBuilder trait supplies is not reported; buildDto() is its typed variant.
 *
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Stmt\ClassMethod>
 */
final readonly class DataBuilderReturnDtoRule implements Rule
{

    public const string IDENTIFIER = 'arch.dataBuilderReturnDto';

    private const string SPATIE_DATA_CLASS = 'Spatie\LaravelData\Data';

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

        if (!TypeCombinator::removeNull($variant->getReturnType())->isArray()->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Data Builder class "%s" method %s() must not return array. Use a DTO extending "%s" instead.',
                    $classReflection->getName(),
                    $node->name->toString(),
                    self::SPATIE_DATA_CLASS,
                ),
            )
                ->identifier(self::IDENTIFIER)
                ->build(),
        ];
    }

    private function isSuppliedByDataBuilderTrait(Scope $scope): bool
    {
        return $scope->isInTrait() && $scope->getTraitReflection()->getName() === DataBuilder::class;
    }

}
