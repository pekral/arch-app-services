<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Applies NoDataBuildersInArchitectureLayersRule to the methods of a trait. PHPStan analyses a trait method once
 * per class that uses the trait, so the method is judged in the context of the using class: a Model Manager,
 * Service or Repository is reported, an Action or a class outside the architecture layers is not.
 *
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node\Stmt\ClassMethod>
 */
final readonly class NoDataBuildersInTraitMethodsRule implements Rule
{

    public function __construct(private NoDataBuildersInArchitectureLayersRule $layerRule)
    {
    }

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
        return $this->layerRule->traitMethodErrors($node, $scope);
    }

}
