<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use ArrayObject;
use Generator;
use Pekral\Arch\DataBuilder\ArchDataBuilder;

final readonly class IterableReturningDataBuilder implements ArchDataBuilder
{

    /**
     * @return iterable<string, mixed>
     */
    public function items(): iterable
    {
        return [];
    }

    /**
     * @return \Generator<int, string>
     */
    public function names(): Generator
    {
        yield 'name';
    }

    /**
     * @return \ArrayObject<string, mixed>|null
     */
    public function payload(bool $empty): ?ArrayObject
    {
        return $empty ? null : new ArrayObject();
    }

}
