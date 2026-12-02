<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\WhereRawBindingsRule;

use Pekral\Arch\Tests\Models\User;

/**
 * whereRaw through a static call on an expression receiver that is given bindings or a literal — must NOT trigger errors.
 */
final class WhereRawWithAllowedExpressionStaticCall
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function handle(string $modelClass, User $user, string $condition): void
    {
        $modelClass::whereRaw($condition, ['active']);
        $user::whereRaw('active = 1');
    }

}
