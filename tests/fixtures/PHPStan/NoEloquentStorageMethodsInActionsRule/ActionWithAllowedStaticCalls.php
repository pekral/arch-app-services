<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

final readonly class ActionWithAllowedStaticCalls implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function __invoke(string $modelClass, User $user): void
    {
        User::query();
        $modelClass::query();
        $user::query();
        DraftStore::create();
    }

}
