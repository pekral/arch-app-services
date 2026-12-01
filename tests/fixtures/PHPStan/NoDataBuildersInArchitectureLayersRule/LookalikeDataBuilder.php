<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

// Valid: named like a Data Builder, but it does not implement ArchDataBuilder, so it is not one.
final readonly class LookalikeDataBuilder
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
