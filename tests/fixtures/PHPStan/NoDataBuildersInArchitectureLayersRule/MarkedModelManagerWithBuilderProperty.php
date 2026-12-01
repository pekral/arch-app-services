<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\ArchModelManager;

final class MarkedModelManagerWithBuilderProperty implements ArchModelManager
{

    private ?UserPayloadBuilder $payloadBuilder = null;

    public function hasBuilder(): bool
    {
        return $this->payloadBuilder instanceof UserPayloadBuilder;
    }

}
