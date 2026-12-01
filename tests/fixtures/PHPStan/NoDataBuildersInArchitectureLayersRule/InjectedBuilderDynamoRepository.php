<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Repository\DynamoDb\BaseRepository;
use Pekral\Arch\Tests\Models\UserDynamoModel;

/**
 * @extends \Pekral\Arch\Repository\DynamoDb\BaseRepository<\Pekral\Arch\Tests\Models\UserDynamoModel>
 */
final readonly class InjectedBuilderDynamoRepository extends BaseRepository
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

    protected function getModelClassName(): string
    {
        return UserDynamoModel::class;
    }

}
