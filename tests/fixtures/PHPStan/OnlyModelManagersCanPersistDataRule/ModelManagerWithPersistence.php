<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyModelManagersCanPersistDataRule;

use Pekral\Arch\ModelManager\Mysql\BaseModelManager;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends BaseModelManager<User>
 */
final class ModelManagerWithPersistence extends BaseModelManager
{

    public function persist(User $user): void
    {
        $user->save();
        User::create(['name' => 'test']);
    }

    protected function getModelClassName(): string
    {
        return User::class;
    }

}
