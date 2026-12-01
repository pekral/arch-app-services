<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\Service\ArchService;

final class TraitConstructorService implements ArchService
{

    use TraitBuilderConstructor;

}
