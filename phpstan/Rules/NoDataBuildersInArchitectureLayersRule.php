<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Pekral\Arch\DataBuilder\DataBuilder;
use Pekral\Arch\PHPStan\Support\DataBuilderUsageDetector;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertiesNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Type\Type;

/**
 * @implements \PHPStan\Rules\Rule<\PHPStan\Node\ClassPropertiesNode>
 */
final readonly class NoDataBuildersInArchitectureLayersRule implements Rule
{

    public const string IDENTIFIER = DataBuilderUsageDetector::IDENTIFIER;

    public function getNodeType(): string
    {
        return ClassPropertiesNode::class;
    }

    /**
     * @param \PHPStan\Node\ClassPropertiesNode $node
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();

        if (!DataBuilderUsageDetector::isTargetLayer($classReflection)) {
            return [];
        }

        return [
            ...$this->traitErrors($node, $classReflection),
            ...$this->propertyErrors($node, $classReflection),
            ...DataBuilderUsageDetector::parameterErrors($node->getClass()->getMethods(), $scope, $classReflection->getName()),
            ...DataBuilderUsageDetector::instantiationErrors($node->getClass()->stmts, $scope, $classReflection->getName()),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function traitErrors(ClassPropertiesNode $node, ClassReflection $classReflection): array
    {
        if (!array_key_exists(DataBuilder::class, $classReflection->getTraits(recursive: true))) {
            return [];
        }

        return [
            DataBuilderUsageDetector::buildError(
                sprintf('%s uses the %s trait.', $classReflection->getName(), DataBuilder::class),
                $node->getClass()->getStartLine(),
            ),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function propertyErrors(ClassPropertiesNode $node, ClassReflection $classReflection): array
    {
        $errors = [];

        foreach ($node->getProperties() as $property) {
            $type = $property->getNativeType() ?? $property->getPhpDocType();

            if ($property->isPromoted() || !$type instanceof Type || !DataBuilderUsageDetector::isDataBuilderType($type)) {
                continue;
            }

            $errors[] = DataBuilderUsageDetector::buildError(
                sprintf('Property %s::$%s is typed as a Data Builder.', $classReflection->getName(), $property->getName()),
                $property->getStartLine(),
                $property->isDeclaredInTrait() ? $classReflection->getNativeProperty($property->getName())->getDeclaringTrait() : null,
                $classReflection->getName(),
            );
        }

        return $errors;
    }

}
