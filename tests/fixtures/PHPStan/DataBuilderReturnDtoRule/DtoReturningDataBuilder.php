<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\Examples\DTO\CreateUserDTO;

// Valid: the public result is a DTO extending Spatie\LaravelData\Data.
final readonly class DtoReturningDataBuilder implements ArchDataBuilder
{

    public function build(string $email, string $name): CreateUserDTO
    {
        return new CreateUserDTO(email: $email, name: $name);
    }

}
