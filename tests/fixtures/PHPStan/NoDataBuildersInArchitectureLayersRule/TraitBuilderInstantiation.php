<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait TraitBuilderInstantiation
{

    /**
     * @return array<string, mixed>
     */
    public function prepare(): array
    {
        return new UserPayloadBuilder()->build([]);
    }

}
