<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

use Pekral\Arch\Tests\Models\User;

final class ClassWithExpressionStaticCall
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     * @param array<string, string> $attributes
     */
    public function store(string $modelClass, User $user, array $attributes): void
    {
        $modelClass::create($attributes);
        $user::create($attributes);
    }

}
