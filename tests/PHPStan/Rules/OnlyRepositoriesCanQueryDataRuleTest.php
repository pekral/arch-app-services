<?php

declare(strict_types = 1);

use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

test('OnlyRepositoriesCanQueryDataRule blocks query methods only in action classes', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/OnlyRepositoriesCanQueryDataRule',
    );
    $prefix = 'Eloquent query method "%s()" cannot be called in Action classes. Found in: '
        . 'Pekral\Arch\Tests\Fixtures\PHPStan\OnlyRepositoriesCanQueryDataRule\\';

    expect($errors)->toHaveKey('ActionWithQuery.php');

    $actionErrors = $errors['ActionWithQuery.php'];
    expect($actionErrors)
        ->toContain(sprintf($prefix . 'ActionWithQuery', 'where'))
        ->toContain(sprintf($prefix . 'ActionWithQuery', 'orderBy'))
        ->toContain(sprintf($prefix . 'ActionWithQuery', 'get'))
        ->toContain(sprintf($prefix . 'ActionWithQuery', 'find'));

    expect($errors)->not->toHaveKey('ControllerWithQuery.php');
    expect($errors)->not->toHaveKey('ControllerWithStaticQuery.php');
    expect($errors)->not->toHaveKey('ServiceWithQuery.php');

    expect($errors)->not->toHaveKey('ValidRepository.php');
    expect($errors)->not->toHaveKey('ValidModelManager.php');
    expect($errors)->not->toHaveKey('ValidModelService.php');
    expect($errors)->not->toHaveKey('ClassWithSafeBuilderOnly.php');
});

test('OnlyRepositoriesCanQueryDataRule blocks query methods called statically on an expression receiver in action classes', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/OnlyRepositoriesCanQueryDataRule',
    );
    $prefix = 'Eloquent query method "%s()" cannot be called in Action classes. Found in: '
        . 'Pekral\Arch\Tests\Fixtures\PHPStan\OnlyRepositoriesCanQueryDataRule\\ActionWithExpressionStaticQuery';

    $ruleErrors = array_values(array_filter(
        $errors['ActionWithExpressionStaticQuery.php'] ?? [],
        static fn (string $msg): bool => str_starts_with($msg, 'Eloquent query method'),
    ));

    expect($ruleErrors)->toBe([
        sprintf($prefix, 'where'),
        sprintf($prefix, 'find'),
    ]);
});

test('OnlyRepositoriesCanQueryDataRule allows an expression static call on a DynamoDB model and outside action classes', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/OnlyRepositoriesCanQueryDataRule',
    );

    expect($errors)
        ->not->toHaveKey('ActionWithAllowedExpressionStaticQuery.php')
        ->not->toHaveKey('ControllerWithExpressionStaticQuery.php');
});
