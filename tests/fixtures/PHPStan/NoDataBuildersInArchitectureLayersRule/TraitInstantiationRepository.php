<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Repository\ArchRepository;

final class TraitInstantiationRepository implements ArchRepository
{

    use TraitBuilderInstantiation;

}
