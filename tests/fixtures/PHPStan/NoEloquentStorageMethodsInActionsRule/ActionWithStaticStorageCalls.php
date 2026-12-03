<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

final readonly class ActionWithStaticStorageCalls implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     * @param array<string, string> $attributes
     */
    public function __invoke(string $modelClass, User $user, array $attributes): void
    {
        User::create($attributes);
        $modelClass::updateOrCreate($attributes);
        $user::firstOrNew($attributes);
    }

}
