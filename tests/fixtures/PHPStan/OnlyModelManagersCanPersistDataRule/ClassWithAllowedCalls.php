<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

use Pekral\Arch\Tests\Models\User;
use Pekral\Arch\Tests\Models\UserDynamoModel;

final class ClassWithAllowedCalls
{

    public function touch(User $user, UserDynamoModel $dynamoUser, DraftStore $draftStore, string $value): void
    {
        $user->getKey();
        $user->refresh();
        $dynamoUser->save();
        UserDynamoModel::create(['name' => $value]);
        $draftStore->save();
        DraftStore::create()->save();
    }

}
