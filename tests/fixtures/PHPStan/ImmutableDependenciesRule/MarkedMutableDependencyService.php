<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\ImmutableDependenciesRule;

use Pekral\Arch\Service\ArchService;

// Invalid: marked with ArchService only, so the dependency must still be readonly.
final class MarkedMutableDependencyService implements ArchService
{

    public function __construct(private PaymentGateway $paymentGateway)
    {
    }

    public function chargeFee(): void
    {
        $this->paymentGateway->charge(1);
    }

}
