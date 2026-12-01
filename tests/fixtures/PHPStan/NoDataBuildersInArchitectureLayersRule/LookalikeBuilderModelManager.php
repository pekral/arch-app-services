<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\Mysql\BaseModelManager;
use Pekral\Arch\Tests\Models\User;

/**
 * @extends \Pekral\Arch\ModelManager\Mysql\BaseModelManager<\Pekral\Arch\Tests\Models\User>
 */
final class LookalikeBuilderModelManager extends BaseModelManager
{

    public function __construct(private readonly LookalikeDataBuilder $lookalikeBuilder)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(LookalikeDataBuilder $lookalikeBuilder): array
    {
        return new LookalikeDataBuilder()->build($lookalikeBuilder->build([]));
    }

    protected function getModelClassName(): string
    {
        return User::class;
    }

}
