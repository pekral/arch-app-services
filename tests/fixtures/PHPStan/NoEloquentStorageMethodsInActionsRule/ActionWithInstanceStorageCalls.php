<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoEloquentStorageMethodsInActionsRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\User;

final readonly class ActionWithInstanceStorageCalls implements ArchAction
{

    public function __invoke(User $user): void
    {
        $user->save();
        $user->delete();
    }

}
