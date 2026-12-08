<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\Tests\Models\User;

final readonly class CollectionReturningDataBuilder implements ArchDataBuilder
{

    /**
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function names(): Collection
    {
        return new Collection();
    }

    /**
     * @return \Illuminate\Support\Collection<int, string>|null
     */
    public function namesOrNull(bool $empty): ?Collection
    {
        return $empty ? null : new Collection();
    }

    /**
     * @return \Illuminate\Support\LazyCollection<int, string>
     */
    public function lazyNames(): LazyCollection
    {
        return LazyCollection::make(['name']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, \Pekral\Arch\Tests\Models\User>
     */
    public function users(): EloquentCollection
    {
        return new EloquentCollection();
    }

    public function user(): User
    {
        return new User();
    }

}
