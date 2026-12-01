<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Service\BaseModelService;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\Service\BaseModelService<\Pekral\Arch\Tests\Models\User>
 */
abstract readonly class InjectedBuilderModelService extends BaseModelService
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

    protected function getModelClass(): string
    {
        return User::class;
    }

}
