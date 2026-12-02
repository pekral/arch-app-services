<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

use Pekral\Arch\Tests\Models\User;
use Pekral\Arch\Tests\Models\UserDynamoModel;

final class ClassWithAllowedCalls
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\UserDynamoModel> $dynamoClass
     * @param class-string<\Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule\DraftStore> $draftClass
     */
    public function touch(
        User $user,
        UserDynamoModel $dynamoUser,
        DraftStore $draftStore,
        string $value,
        string $dynamoClass,
        string $draftClass,
    ): void {
        $user->getKey();
        $user->refresh();
        $dynamoUser->save();
        UserDynamoModel::create(['name' => $value]);
        $draftStore->save();
        DraftStore::create()->save();
        $dynamoClass::create(['name' => $value]);
        $dynamoUser::create(['name' => $value]);
        $draftClass::create();
        $draftStore::create();
    }

}
