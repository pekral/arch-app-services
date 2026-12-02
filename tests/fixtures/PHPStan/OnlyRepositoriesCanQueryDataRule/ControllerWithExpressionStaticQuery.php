<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyRepositoriesCanQueryDataRule;

use Pekral\Arch\Tests\Models\User;

final class ControllerWithExpressionStaticQuery
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function show(string $modelClass, User $user): void
    {
        $modelClass::find(1);
        $user::find(1);
    }

}
