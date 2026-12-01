<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\DataBuilder\DataBuilder;
use Pekral\Arch\PHPStan\Support\ArchitectureLayerMatcher;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertiesNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Forbids a Data Builder in a Model Manager, a Service or a Repository. These layers receive data that is
 * already built: a Model Manager persists it, a Repository reads, a Service combines the two. Building the
 * payload belongs to the Action, which owns data transformation.
 *
 * A Data Builder is a class that implements ArchDataBuilder, whatever its name. A target class is reported when it
 * - declares a property typed as a Data Builder (a promoted constructor property is reported as its parameter),
 * - declares a method or constructor parameter typed as a Data Builder,
 * - instantiates a Data Builder with `new`,
 * - uses the DataBuilder trait.
 *
 * A trait the target class uses is part of the class: NoDataBuildersInTraitMethodsRule hands every trait method
 * to traitMethodErrors(), which applies the parameter and `new` checks of the class body to it. A trait used only
 * by an Action or by a class outside the architecture layers is never reported.
 *
 * The target layers are the ones ArchitectureLayerMatcher recognises, except the Action: an Action builds the
 * payload and may use a Data Builder freely.
 *
 * @implements \PHPStan\Rules\Rule<\PHPStan\Node\ClassPropertiesNode>
 */
final readonly class NoDataBuildersInArchitectureLayersRule implements Rule
{

    public const string IDENTIFIER = 'arch.noDataBuilderInLayer';

    private const string ADVICE = 'Build the payload in the Action and pass the ready data to the Model Manager, Service or Repository.';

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

        if (!$this->isTargetLayer($classReflection)) {
            return [];
        }

        return [
            ...$this->traitErrors($node, $classReflection),
            ...$this->propertyErrors($node, $classReflection->getName()),
            ...$this->parameterErrors($node->getClass()->getMethods(), $scope, $classReflection->getName()),
            ...$this->instantiationErrors($node->getClass()->stmts, $scope, $classReflection->getName()),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function traitMethodErrors(ClassMethod $method, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (!$scope->isInTrait() || !$classReflection instanceof ClassReflection || !$this->isTargetLayer($classReflection)) {
            return [];
        }

        return [
            ...$this->parameterErrors([$method], $scope, $classReflection->getName()),
            ...$this->instantiationErrors($method->stmts ?? [], $scope, $classReflection->getName()),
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
            $this->buildError(
                sprintf('%s uses the %s trait.', $classReflection->getName(), DataBuilder::class),
                $node->getClass()->getStartLine(),
            ),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function propertyErrors(ClassPropertiesNode $node, string $className): array
    {
        $errors = [];

        foreach ($node->getProperties() as $property) {
            $type = $property->getNativeType() ?? $property->getPhpDocType();

            if ($property->isPromoted() || !$type instanceof Type || !$this->isDataBuilderType($type)) {
                continue;
            }

            $errors[] = $this->buildError(
                sprintf('Property %s::$%s is typed as a Data Builder.', $className, $property->getName()),
                $property->getStartLine(),
            );
        }

        return $errors;
    }

    /**
     * @param array<\PhpParser\Node\Stmt\ClassMethod> $methods
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function parameterErrors(array $methods, Scope $scope, string $className): array
    {
        $errors = [];

        foreach ($methods as $method) {
            foreach ($method->params as $param) {
                if ($param->type === null || !$this->isDataBuilderType($scope->getFunctionType($param->type, isNullable: false, isVariadic: false))) {
                    continue;
                }

                $errors[] = $this->buildError(
                    sprintf('Parameter $%s of %s::%s() is typed as a Data Builder.', $this->parameterName($param), $className, $method->name->toString()),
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
    private function instantiationErrors(array $statements, Scope $scope, string $className): array
    {
        $errors = [];

        foreach (new NodeFinder()->findInstanceOf($statements, New_::class) as $instantiation) {
            if (!$instantiation->class instanceof Name || !$this->isDataBuilderType($scope->resolveTypeByName($instantiation->class))) {
                continue;
            }

            $errors[] = $this->buildError(
                sprintf('%s instantiates a Data Builder with "new".', $className),
                $instantiation->getStartLine(),
            );
        }

        return $errors;
    }

    private function isTargetLayer(ClassReflection $classReflection): bool
    {
        return ArchitectureLayerMatcher::isArchitectureClass($classReflection) && !$classReflection->is(ArchAction::class);
    }

    private function isDataBuilderType(Type $type): bool
    {
        return array_any(
            TypeCombinator::removeNull($type)->getObjectClassReflections(),
            static fn (ClassReflection $classReflection): bool => $classReflection->is(ArchDataBuilder::class),
        );
    }

    private function parameterName(Param $param): string
    {
        return $param->var instanceof Variable && is_string($param->var->name) ? $param->var->name : '';
    }

    private function buildError(string $description, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($description . ' ' . self::ADVICE)
            ->identifier(self::IDENTIFIER)
            ->line($line)
            ->build();
    }

}
