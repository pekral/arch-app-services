<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait TraitBuilderProperty
{

    private ?UserPayloadBuilder $payloadBuilder = null;

    public function hasBuilder(): bool
    {
        return $this->payloadBuilder instanceof UserPayloadBuilder;
    }

}
