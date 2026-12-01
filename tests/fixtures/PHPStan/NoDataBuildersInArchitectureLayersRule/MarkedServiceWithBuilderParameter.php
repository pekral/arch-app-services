<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Service\ArchService;

final readonly class MarkedServiceWithBuilderParameter implements ArchService
{

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

}
