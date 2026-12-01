<?php

declare(strict_types = 1);

namespace Pekral\Arch\PHPStan\Rules;

use Pekral\Arch\PHPStan\Support\CallReceiverResolver;
use Pekral\Arch\PHPStan\Support\EntryPointViolations;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\StaticMethodCallableNode;
use PHPStan\Rules\Rule;

/**
 * @implements \PHPStan\Rules\Rule<\PHPStan\Node\StaticMethodCallableNode>
 */
final readonly class EntryPointStaticCallablesRule implements Rule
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
        return StaticMethodCallableNode::class;
    }

    /**
     * @param \PHPStan\Node\StaticMethodCallableNode $node
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->violations->forCall(CallReceiverResolver::staticCallReceiver($node->getClass(), $scope), $node->getName(), $node, $scope);
    }

}
