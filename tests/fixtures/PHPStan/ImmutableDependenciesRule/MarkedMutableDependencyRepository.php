<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\ImmutableDependenciesRule;

use Pekral\Arch\Repository\ArchRepository;

// Invalid: marked with ArchRepository only, so the dependency must still be readonly.
final class MarkedMutableDependencyRepository implements ArchRepository
{

    public function __construct(private PaymentGateway $paymentGateway)
    {
    }

    public function chargeFee(): void
    {
        $this->paymentGateway->charge(1);
    }

}
