<?php

declare(strict_types = 1);

use Pekral\Arch\Tests\PHPStan\Helpers\PhpstanFixtureRunner;

test('NoDirectDatabaseQueriesInActionsRule blocks forbidden query builder methods in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    expect($errors)->toHaveKey('ActionWithForbiddenQueryMethods.php');

    $forbiddenErrors = $errors['ActionWithForbiddenQueryMethods.php'];
    expect($forbiddenErrors)
        ->toContain('Query builder method "where()" cannot be called in Action classes. Data retrieval with conditions must be in Repository class.')
        ->toContain('Query builder method "orderBy()" cannot be called in Action classes. Data retrieval with conditions must be in Repository class.');
});

test('NoDirectDatabaseQueriesInActionsRule blocks scope chained before retrieval on a query builder in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    expect($errors)->toHaveKey('ActionWithBuilderScopeChain.php');

    $scopeErrors = $errors['ActionWithBuilderScopeChain.php'];
    expect($scopeErrors)->toContain(
        'Eloquent scope "active()" cannot be called in Action classes. Data retrieval with conditions must be in Repository class.',
    );
});

test('NoDirectDatabaseQueriesInActionsRule allows scope calls on model instances in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    $instanceErrors = $errors['ActionWithScopeOnModelInstance.php'] ?? [];
    $scopeErrors = array_filter(
        $instanceErrors,
        static fn (string $msg): bool => str_contains($msg, 'Eloquent scope "active()"'),
    );

    expect($scopeErrors)->toBeEmpty();
});

test('NoDirectDatabaseQueriesInActionsRule allows boolean helper methods on model instances in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    expect($errors)->not->toHaveKey('ActionWithBooleanHelperMethod.php');
});

test('NoDirectDatabaseQueriesInActionsRule allows bare retrieval methods without conditions in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    // Filter only errors originating from this rule — other rules may flag the same fixture.
    $ruleErrors = array_filter(
        $errors['ActionWithAllowedRetrievalOnly.php'] ?? [],
        static fn (string $msg): bool => str_contains($msg, 'Query builder method')
            || str_contains($msg, 'Eloquent scope "'),
    );

    expect($ruleErrors)->toBeEmpty();
});

test('NoDirectDatabaseQueriesInActionsRule blocks forbidden query methods called statically on an expression receiver in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    $ruleErrors = array_values(array_filter(
        $errors['ActionWithExpressionStaticQuery.php'] ?? [],
        static fn (string $msg): bool => str_starts_with($msg, 'Query builder method'),
    ));

    expect($ruleErrors)->toBe([
        'Query builder method "where()" cannot be called in Action classes. Data retrieval with conditions must be in Repository class.',
        'Query builder method "orderBy()" cannot be called in Action classes. Data retrieval with conditions must be in Repository class.',
    ]);
});

test('NoDirectDatabaseQueriesInActionsRule allows safe static calls on an expression receiver in Actions', function (): void {
    $errors = PhpstanFixtureRunner::run(
        __DIR__ . '/../../../tests/fixtures/PHPStan/NoDirectDatabaseQueriesInActionsRule',
    );

    $ruleErrors = array_filter(
        $errors['ActionWithAllowedExpressionStaticCall.php'] ?? [],
        static fn (string $msg): bool => str_starts_with($msg, 'Query builder method')
            || str_starts_with($msg, 'Eloquent scope "'),
    );

    expect($ruleErrors)->toBeEmpty();
});
