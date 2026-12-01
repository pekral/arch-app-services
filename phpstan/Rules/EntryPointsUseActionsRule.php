<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Illuminate\Console\Command;
use Illuminate\Routing\Controller;
use Pekral\Arch\PHPStan\Support\ActionClassMatcher;
use Pekral\Arch\PHPStan\Support\ArchitectureLayerMatcher;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * @implements \PHPStan\Rules\Rule<\PhpParser\Node>
 */
final readonly class EntryPointsUseActionsRule implements Rule
{

    public const string IDENTIFIER = 'arch.entryPointUsesAction';

    private const string ADVICE = 'Inject an Action and let it reach the Service or Model Manager. A Repository read is allowed.';

    private const string DYNAMIC_METHOD_NAME = '{dynamic}';

    private const array ENTRY_POINT_TYPES = [Controller::class, Command::class];

    /**
     * @param list<string> $entryPointNamespaces
     */
    public function __construct(private array $entryPointNamespaces = [])
    {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (!$classReflection instanceof ClassReflection || !$this->isEntryPoint($classReflection)) {
            return [];
        }

        return match (true) {
            $node instanceof Param => $this->injectionErrors($node, $scope, $classReflection),
            $node instanceof MethodCall => $this->callErrors(
                $scope->getType($node->var),
                $node->name,
                $classReflection,
                $node->getStartLine(),
            ),
            $node instanceof StaticCall && $node->class instanceof Name => $this->callErrors(
                $scope->resolveTypeByName($node->class),
                $node->name,
                $classReflection,
                $node->getStartLine(),
            ),
            default => [],
        };
    }

    private function isEntryPoint(ClassReflection $classReflection): bool
    {
        if (ArchitectureLayerMatcher::isArchitectureClass($classReflection)) {
            return false;
        }

        return array_any(self::ENTRY_POINT_TYPES, static fn (string $type): bool => $classReflection->is($type))
            || ActionClassMatcher::findNamespace($classReflection, $this->entryPointNamespaces) !== null;
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function injectionErrors(Param $param, Scope $scope, ClassReflection $classReflection): array
    {
        if (!$param->type instanceof Node) {
            return [];
        }

        $layer = $this->describeLayer($scope->getFunctionType($param->type, isNullable: false, isVariadic: false));

        if ($layer === null) {
            return [];
        }

        return [
            $this->buildError(
                sprintf(
                    'Entry point %s must not depend on %s through the parameter $%s.',
                    $classReflection->getName(),
                    $layer,
                    $param->var instanceof Variable && is_string($param->var->name) ? $param->var->name : '',
                ),
                $param->getStartLine(),
            ),
        ];
    }

    /**
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function callErrors(Type $receiverType, Node $methodName, ClassReflection $classReflection, int $line): array
    {
        $layer = $this->describeLayer($receiverType);

        if ($layer === null) {
            return [];
        }

        return [
            $this->buildError(
                sprintf(
                    'Entry point %s must not call %s() on %s.',
                    $classReflection->getName(),
                    $methodName instanceof Identifier ? $methodName->toString() : self::DYNAMIC_METHOD_NAME,
                    $layer,
                ),
                $line,
            ),
        ];
    }

    private function describeLayer(Type $type): ?string
    {
        foreach (TypeCombinator::removeNull($type)->getObjectClassReflections() as $reflection) {
            if (ArchitectureLayerMatcher::isServiceType($reflection)) {
                return sprintf('the Service %s', $reflection->getName());
            }

            if (ArchitectureLayerMatcher::isModelManagerType($reflection)) {
                return sprintf('the Model Manager %s', $reflection->getName());
            }
        }

        return null;
    }

    private function buildError(string $description, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message($description . ' ' . self::ADVICE)
            ->identifier(self::IDENTIFIER)
            ->line($line)
            ->build();
    }

}
