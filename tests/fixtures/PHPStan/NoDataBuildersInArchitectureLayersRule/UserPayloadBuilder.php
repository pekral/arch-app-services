<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\DataBuilder\ArchDataBuilder;

final readonly class UserPayloadBuilder implements ArchDataBuilder
{

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function build(array $data): array
    {
        return $data;
    }

}
