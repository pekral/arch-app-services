# DataBuilder

The `Pekral\Arch\DataBuilder\DataBuilder` trait provides a simple way to apply a sequence of transformations to any input data via the Laravel Pipeline. `build()` returns an array that is ready to be passed further (typically to a service or model manager). `buildDto()` returns the same result as a DTO.

## Feature overview

- `build()` validates that pipeline keys are consistent—either all numeric or all strings. The only allowed mix is the special `'*'` key that represents a global stage.
- All pipe definitions are resolved from the container through `app(Pipeline::class)` and receive the entire data array.
- Numeric keys (or `'*'`) are processed first, followed by string-keyed segments in their declared order.

## Basic usage

```php
<?php

namespace App\Actions\Product;

use Pekral\Arch\DataBuilder\DataBuilder;

final readonly class CreateProduct
{
    use DataBuilder;

    public function __construct(private ProductService $productService)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __invoke(array $data): Product
    {
        $transformedData = $this->build($data, [
            NormalizeProductNamePipe::class,
            ValidateProductCategoryPipe::class,
        ]);

        return $this->productService->create($transformedData);
    }
}
```

## Named pipes and order

Pipes can be keyed with strings for clarity. Keys are only used to separate blocks and must share the same type across the definition.

```php
<?php

namespace App\Actions\User;

use Pekral\Arch\DataBuilder\DataBuilder;

final readonly class CreateUser
{
    use DataBuilder;

    public function __construct(private UserModelService $userModelService)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __invoke(array $data): User
    {
        $transformedData = $this->build($data, [
            '*' => NormalizeUserDataPipe::class, // runs first
            'email' => LowercaseEmailPipe::class,
            'name' => UcFirstNamePipe::class,
        ]);

        return $this->userModelService->create($transformedData);
    }
}
```

> **Note:** do not mix numeric and string keys. When you need both a global phase and named pipes, use the `'*'` key for the common stage and then rely solely on string keys.

## Defining a pipe

The package does not ship with its own contract—this is the minimal recommended interface:

```php
<?php

namespace App\Actions\User\Pipes;

interface BuilderPipe
{
    /**
     * @param array<string, mixed> $data
     * @param callable(array<string, mixed>): array<string, mixed> $next
     * @return array<string, mixed>
     */
    public function handle(array $data, callable $next): array;
}
```

An implementation only needs to adjust the data and forward it:

```php
final readonly class LowercaseEmailPipe implements BuilderPipe
{
    public function handle(array $data, callable $next): array
    {
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        return $next($data);
    }
}
```

## `build` reference

```php
array<string, mixed> build(mixed $data, array $pipelines = [])
```

- **$data** – input dataset (array, DTO converted to array, etc.).
- **$pipelines** – list of pipe class names (`class-string`). When string keys are used the original order is respected.

The return value is always an associative array. If a pipe needs to produce a different structure temporarily, it should convert the result back to an array before returning.

## `buildDto` reference

```php
TData buildDto(mixed $data, string $dtoClass, array $pipelines = [])
```

- **$data** and **$pipelines** – the same as in `build()`; the pipes run in the same order and keep working on arrays.
- **$dtoClass** – a class extending `Spatie\LaravelData\Data`. Any other class throws an `InvalidArgumentException`. The pipeline result is passed to `$dtoClass::from()`.

The return value is an instance of `$dtoClass`.

```php
$dto = $this->buildDto($data, CreateUserDTO::class, [LowercaseEmailPipe::class]);
```

`build()` stays for backward compatibility. A class that implements `ArchDataBuilder` returns a DTO, a Laravel collection, a data collection or a paginator from its public methods, and the `DataBuilderReturnDtoRule` PHPStan rule reports a public method whose iterable return type is none of them (an array, `iterable`, a `Generator`). See [DataBuilderReturnDtoRule](phpstan-rules.md#22-databuilderreturndtorule).

## Examples

- `examples/Actions/User/CreateUser.php`
- `examples/Actions/User/Pipes/LowercaseEmailPipe.php`
- `examples/Actions/User/Pipes/UcFirstNamePipe.php`