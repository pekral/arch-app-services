<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyRepositoriesCanQueryDataRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

final readonly class ActionWithExpressionStaticQuery implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\User> $modelClass
     */
    public function __invoke(string $modelClass, User $user): void
    {
        $modelClass::where('name', 'test');
        $user::find(1);
    }

}
