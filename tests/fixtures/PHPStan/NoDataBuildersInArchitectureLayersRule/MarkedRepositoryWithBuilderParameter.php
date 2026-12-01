<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Repository\ArchRepository;

final readonly class MarkedRepositoryWithBuilderParameter implements ArchRepository
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

}
