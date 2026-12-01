<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\Mysql\BaseModelManager;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\ModelManager\Mysql\BaseModelManager<\Pekral\Arch\Tests\Models\User>
 */
final class ModelManagerWithBuilderMethodParameter extends BaseModelManager
{

    /**
     * @return array<string, mixed>
     */
    public function prepare(?UserPayloadBuilder $payloadBuilder): array
    {
        return $payloadBuilder instanceof UserPayloadBuilder ? $payloadBuilder->build([]) : [];
    }

    protected function getModelClassName(): string
    {
        return User::class;
    }

}
