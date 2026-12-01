<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\DataBuilder\DataBuilder;

// Valid: an Action owns data transformation, so it may inject, instantiate and use a Data Builder.
final readonly class BuildingAction implements ArchAction
{

    use DataBuilder;

    public function __construct(private UserPayloadBuilder $payloadBuilder)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        return $this->payloadBuilder->build(new UserPayloadBuilder()->build([]));
    }

}
