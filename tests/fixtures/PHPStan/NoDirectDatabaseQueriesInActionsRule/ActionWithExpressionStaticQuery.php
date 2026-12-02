<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDirectDatabaseQueriesInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

/**
 * Action that calls a conditional query method through a static call on an expression receiver — must trigger errors.
 */
final readonly class ActionWithExpressionStaticQuery implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function __invoke(string $modelClass, User $user): void
    {
        $modelClass::where('name', 'test');
        $user::orderBy('name');
    }

}
