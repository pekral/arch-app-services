<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\WhereRawBindingsRule;

use Pekral\Arch\Tests\Models\User;

/**
 * whereRaw through a static call on an expression receiver, without bindings — must trigger errors.
 */
final class WhereRawWithExpressionStaticCall
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function handle(string $modelClass, User $user, string $condition): void
    {
        $modelClass::whereRaw($condition);
        $user::orWhereRaw($condition);
    }

}
