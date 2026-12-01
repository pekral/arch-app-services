<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\NoDataBuildersInArchitectureLayersRule;

use Pekral\Arch\ModelManager\ArchModelManager;

final class TraitParameterDefaultModelManager implements ArchModelManager
{

    use TraitBuilderParameterDefault;

}
