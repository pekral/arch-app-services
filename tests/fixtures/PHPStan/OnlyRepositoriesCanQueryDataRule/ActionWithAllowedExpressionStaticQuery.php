<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\OnlyRepositoriesCanQueryDataRule;

use Pekral\Arch\Action\ArchAction;
use Pekral\Arch\Tests\Models\UserDynamoModel;

final readonly class ActionWithAllowedExpressionStaticQuery implements ArchAction
{

    /**
     * @param class-string<\Pekral\Arch\Tests\Models\UserDynamoModel> $dynamoClass
     */
    public function __invoke(string $dynamoClass, UserDynamoModel $dynamoUser): void
    {
        $dynamoClass::find(1);
        $dynamoUser::find(1);
    }

}
