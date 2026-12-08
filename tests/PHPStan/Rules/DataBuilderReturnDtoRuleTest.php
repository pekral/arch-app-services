<?php

declare(strict_types = 1);

use Pekral\Arch\PHPStan\Rules\DataBuilderReturnDtoRule;
use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

const DATA_BUILDER_RETURN_DTO_FIXTURES = __DIR__ . '/../../../tests/fixtures/PHPStan/DataBuilderReturnDtoRule';

function dataBuilderReturnDtoMessage(string $class, string $method): string
{
    return sprintf(
        'Data Builder class "%s" method %s() must not return an array or another iterable. '
        . 'Use a DTO extending "Spatie\LaravelData\Data", a Laravel collection, a data collection or a paginator instead.',
        $class,
        $method,
    );
}

test('DataBuilderReturnDtoRule reports every public Data Builder method that returns an array', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);
    $class = 'Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule\ArrayReturningDataBuilder';

    // describe() (string) and protectedPayload() add no message.
    expect($errors['ArrayReturningDataBuilder.php'] ?? [])->toBe([
        dataBuilderReturnDtoMessage($class, 'build'),
        dataBuilderReturnDtoMessage($class, 'buildOrNull'),
        dataBuilderReturnDtoMessage($class, 'names'),
        dataBuilderReturnDtoMessage($class, 'payload'),
    ]);
});

test('DataBuilderReturnDtoRule reports every public Data Builder method that returns an iterable other than an allowed collection', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);
    $class = 'Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule\IterableReturningDataBuilder';

    expect($errors['IterableReturningDataBuilder.php'] ?? [])->toBe([
        dataBuilderReturnDtoMessage($class, 'items'),
        dataBuilderReturnDtoMessage($class, 'names'),
        dataBuilderReturnDtoMessage($class, 'payload'),
    ]);
});

test('DataBuilderReturnDtoRule does not report a Data Builder that returns a Laravel collection or a non-iterable result', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);

    expect($errors)->not->toHaveKey('CollectionReturningDataBuilder.php');
});

test('DataBuilderReturnDtoRule does not report a Data Builder that returns a data collection or a paginator', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);

    expect($errors)->not->toHaveKey('PaginatorReturningDataBuilder.php');
});

test('DataBuilderReturnDtoRule does not report a Data Builder that returns a DTO', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);

    expect($errors)->not->toHaveKey('DtoReturningDataBuilder.php');
});

test('DataBuilderReturnDtoRule does not report a class without the ArchDataBuilder marker', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);

    expect($errors)->not->toHaveKey('NotADataBuilder.php');
});

test('DataBuilderReturnDtoRule does not report the build method of the DataBuilder trait', function (): void {
    // Errors in a trait file are kept only when the trait file is analysed, so analyse it with the fixtures.
    $errors = PhpstanFixtureRunner::run(
        DATA_BUILDER_RETURN_DTO_FIXTURES,
        additionalFiles: [__DIR__ . '/../../../src/DataBuilder/DataBuilder.php'],
    );

    expect($errors)->not->toHaveKey('MarkedDataBuilderWithTrait.php')
        ->and(array_filter(array_keys($errors), static fn (string $file): bool => str_starts_with($file, 'DataBuilder.php')))->toBe([]);
});

test('DataBuilderReturnDtoRule reports an array method that a project trait supplies to a Data Builder', function (): void {
    $errors = PhpstanFixtureRunner::run(DATA_BUILDER_RETURN_DTO_FIXTURES);

    $traitFile = 'TraitDeclaringArrayMethod.php (in context of class Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule\TraitUsingDataBuilder)';

    expect($errors[$traitFile] ?? [])->toBe([
        dataBuilderReturnDtoMessage('Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule\TraitUsingDataBuilder', 'toPayload'),
    ]);
});

test('DataBuilderReturnDtoRule reports each violation with its ignore identifier', function (): void {
    $identifiers = PhpstanFixtureRunner::runIdentifiers(DATA_BUILDER_RETURN_DTO_FIXTURES);

    expect($identifiers['ArrayReturningDataBuilder.php'] ?? [])
        ->toBe(array_fill(0, 4, DataBuilderReturnDtoRule::IDENTIFIER));
});
