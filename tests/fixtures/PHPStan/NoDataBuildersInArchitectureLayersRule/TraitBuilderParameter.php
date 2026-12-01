<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait TraitBuilderParameter
{

    public function prepare(?UserPayloadBuilder $payloadBuilder): bool
    {
        return $payloadBuilder instanceof UserPayloadBuilder;
    }

}
