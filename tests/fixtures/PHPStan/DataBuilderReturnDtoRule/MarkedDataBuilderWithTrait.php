<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\DataBuilder\DataBuilder;
use Pekral\Arch\Examples\DTO\CreateUserDTO;

// Valid: build() comes from the DataBuilder trait and is not reported; buildDto() returns a DTO.
final class MarkedDataBuilderWithTrait implements ArchDataBuilder
{

    use DataBuilder;

    public function create(string $email, string $name): CreateUserDTO
    {
        return $this->buildDto(['email' => $email, 'name' => $name], CreateUserDTO::class);
    }

}
