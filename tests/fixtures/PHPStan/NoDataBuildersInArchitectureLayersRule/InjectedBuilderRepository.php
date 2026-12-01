<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Repository\Mysql\BaseRepository;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\Repository\Mysql\BaseRepository<\Pekral\Arch\Tests\Models\User>
 */
final readonly class InjectedBuilderRepository extends BaseRepository
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

    protected function getModelClassName(): string
    {
        return User::class;
    }

}
