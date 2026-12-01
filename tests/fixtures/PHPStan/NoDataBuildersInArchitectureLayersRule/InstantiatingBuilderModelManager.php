<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\Mysql\BaseModelManager;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\ModelManager\Mysql\BaseModelManager<\Pekral\Arch\Tests\Models\User>
 */
final class InstantiatingBuilderModelManager extends BaseModelManager
{

    /**
     * @return array<string, mixed>
     */
    public function prepare(): array
    {
        return new UserPayloadBuilder()->build([]);
    }

    protected function getModelClassName(): string
    {
        return User::class;
    }

}
