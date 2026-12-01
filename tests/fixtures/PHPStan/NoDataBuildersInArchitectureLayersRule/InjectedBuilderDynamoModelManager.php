<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\DynamoDb\BaseModelManager;
use Pekral\Arch\Tests\Models\UserDynamoModel;

/**
 * @extends \Pekral\Arch\ModelManager\DynamoDb\BaseModelManager<\Pekral\Arch\Tests\Models\UserDynamoModel>
 */
final class InjectedBuilderDynamoModelManager extends BaseModelManager
{

    public function __construct(private readonly UserPayloadBuilder $payloadBuilder)
    {
    }

    protected function getModelClassName(): string
    {
        return UserDynamoModel::class;
    }

}
