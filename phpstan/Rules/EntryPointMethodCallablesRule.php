<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Pekral\Arch\PHPStan\Support\EntryPointViolations;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodCallableNode;
use PHPStan\Rules\Rule;

/**
 * @implements \PHPStan\Rules\Rule<\PHPStan\Node\MethodCallableNode>
 */
final readonly class EntryPointMethodCallablesRule implements Rule
{

    public const string IDENTIFIER = EntryPointViolations::IDENTIFIER;

    private EntryPointViolations $violations;

    /**
     * @param list<string> $entryPointNamespaces
     */
    public function __construct(array $entryPointNamespaces = [])
    {
        $this->violations = new EntryPointViolations($entryPointNamespaces);
    }

    public function getNodeType(): string
    {
        return MethodCallableNode::class;
    }

    /**
     * @param \PHPStan\Node\MethodCallableNode $node
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->violations->forCall($scope->getType($node->getVar()), $node->getName(), $node, $scope);
    }

}
