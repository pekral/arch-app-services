<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait TraitBuilderParameterDefault
{

    /**
     * @return array<string, mixed>
     */
    public function prepare(object $builder = new UserPayloadBuilder()): array
    {
        return [$builder];
    }

}
