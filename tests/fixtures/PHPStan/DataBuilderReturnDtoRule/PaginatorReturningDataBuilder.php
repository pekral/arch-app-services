<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Illuminate\Contracts\Pagination\CursorPaginator as CursorPaginatorContract;
use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Pekral\Arch\DataBuilder\ArchDataBuilder;
use Pekral\Arch\Examples\DTO\CreateUserDTO;
use Spatie\LaravelData\CursorPaginatedDataCollection;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\PaginatedDataCollection;

final readonly class PaginatorReturningDataBuilder implements ArchDataBuilder
{

    /**
     * @return \Spatie\LaravelData\DataCollection<int, \Pekral\Arch\Examples\DTO\CreateUserDTO>
     */
    public function users(): DataCollection
    {
        return new DataCollection(CreateUserDTO::class, []);
    }

    /**
     * @return \Spatie\LaravelData\PaginatedDataCollection<int, \Pekral\Arch\Examples\DTO\CreateUserDTO>
     */
    public function pagedUsers(): PaginatedDataCollection
    {
        return new PaginatedDataCollection(CreateUserDTO::class, new Paginator([], 15));
    }

    /**
     * @return \Spatie\LaravelData\CursorPaginatedDataCollection<int, \Pekral\Arch\Examples\DTO\CreateUserDTO>
     */
    public function cursorPagedUsers(): CursorPaginatedDataCollection
    {
        return new CursorPaginatedDataCollection(CreateUserDTO::class, new CursorPaginator([], 15));
    }

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, string>
     */
    public function names(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, 15);
    }

    /**
     * @return \Illuminate\Contracts\Pagination\Paginator<int, string>
     */
    public function simpleNames(): PaginatorContract
    {
        return new Paginator([], 15);
    }

    /**
     * @return \Illuminate\Contracts\Pagination\CursorPaginator<int, string>
     */
    public function cursorNames(): CursorPaginatorContract
    {
        return new CursorPaginator([], 15);
    }

}
