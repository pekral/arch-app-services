<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

trait ActionOnlyBuilderTrait
{

    /**
     * @return array<string, mixed>
     */
    public function prepare(UserPayloadBuilder $payloadBuilder): array
    {
        return $payloadBuilder->build(new UserPayloadBuilder()->build([]));
    }

}
