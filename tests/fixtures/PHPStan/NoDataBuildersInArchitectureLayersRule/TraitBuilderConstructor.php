<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait TraitBuilderConstructor
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

}
