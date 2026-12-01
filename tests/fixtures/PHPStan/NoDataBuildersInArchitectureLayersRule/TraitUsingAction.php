<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Action\ArchAction;

final readonly class TraitUsingAction implements ArchAction
{

    use ActionOnlyBuilderTrait;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        return $this->prepare(new UserPayloadBuilder());
    }

}
