<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\ImmutableDependenciesRule;

use Pekral\Arch\ModelManager\ArchModelManager;

// Invalid: marked with ArchModelManager only, so the dependency must still be readonly.
final class MarkedMutableDependencyModelManager implements ArchModelManager
{

    public function __construct(private PaymentGateway $paymentGateway)
    {
    }

    public function chargeFee(): void
    {
        $this->paymentGateway->charge(1);
    }

}
