<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

use Pekral\Arch\Tests\Models\User;

final class ControllerWithPersistence
{

    /**
     * @param array<string, string> $attributes
     */
    public function store(User $user, array $attributes): void
    {
        $user->save();
        $user->update($attributes);
        User::create($attributes);
        User::query()->delete();
    }

}
