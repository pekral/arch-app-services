<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDirectDatabaseQueriesInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

/**
 * Action that uses allowed static calls on an expression receiver — must NOT trigger errors.
 */
final readonly class ActionWithAllowedExpressionStaticCall implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function __invoke(string $modelClass, User $user): void
    {
        $modelClass::query();
        $user::active();
    }

}
