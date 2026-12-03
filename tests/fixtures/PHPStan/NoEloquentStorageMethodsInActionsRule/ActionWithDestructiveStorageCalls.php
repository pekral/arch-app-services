<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

final readonly class ActionWithDestructiveStorageCalls implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     * @param array<string, string> $attributes
     */
    public function __invoke(string $modelClass, User $user, array $attributes): void
    {
        User::destroy(1);
        $modelClass::forceDestroy(1);
        $user->restore();
        User::truncate();
        User::forceCreate($attributes);
        $user::forceCreate($attributes);
        $user->forceCreate($attributes);
    }

}
