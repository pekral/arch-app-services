<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

use Pekral\Arch\Tests\Models\User;

final class ClassWithStaticStorageCalls
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     * @param array<string, string> $attributes
     */
    public function store(string $modelClass, User $user, array $attributes): void
    {
        User::create($attributes);
        $modelClass::create($attributes);
        $user::create($attributes);
        $user->save();
        User::destroy(1);
        $modelClass::forceDestroy(1);
        $user->restore();
        User::truncate();
        User::forceCreate($attributes);
    }

}
