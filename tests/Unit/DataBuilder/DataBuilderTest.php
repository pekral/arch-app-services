<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Unit\DataBuilder;

use Closure;
use InvalidArgumentException;
use Pekral\Arch\DataBuilder\DataBuilder;
use Pekral\Arch\Examples\Actions\User\Pipes\LowercaseEmailPipe;
use Pekral\Arch\Examples\DTO\CreateUserDTO;

test('build processes data with integer keys', function (): void {
    $builder = new TestClassWithDataBuilder();
    $data = ['name' => 'John', 'email' => 'john@example.com'];
    $pipelines = [
        TestPipe::class,
        TestPipe2::class,
    ];

    $result = $builder->build($data, $pipelines);

    expect($result)->toBe(['name' => 'John', 'email' => 'john@example.com', 'processed' => true, 'processed2' => true]);
});

test('build processes data with string keys', function (): void {
    $builder = new TestClassWithDataBuilder();
    $data = ['name' => 'Jane', 'email' => 'jane@example.com'];
    $pipelines = [
        'pipe1' => TestPipe::class,
        'pipe2' => TestPipe2::class,
    ];

    $result = $builder->build($data, $pipelines);

    expect($result)->toBe(['name' => 'Jane', 'email' => 'jane@example.com', 'processed' => true, 'processed2' => true]);
});

test('build throws exception with mixed keys', function (): void {
    $builder = new TestClassWithDataBuilder();
    $data = ['name' => 'Bob'];
    // phpcs:ignore SlevomatCodingStandard.Arrays.DisallowPartiallyKeyed
    $pipelines = [
        TestPipe::class,
        'specific' => TestPipe2::class,
    ];

    $builder->build($data, $pipelines);
})->throws(InvalidArgumentException::class, 'Pipes keys must be either string or integer');

test('build returns original data with empty pipelines', function (): void {
    $builder = new TestClassWithDataBuilder();
    $data = ['name' => 'Alice'];
    $pipelines = [];

    $result = $builder->build($data, $pipelines);

    expect($result)->toBe(['name' => 'Alice']);
});

test('buildDto returns the DTO built from the pipeline result', function (): void {
    $builder = new TestClassWithDataBuilder();
    $data = ['email' => 'John@Example.COM', 'name' => 'John'];

    $result = $builder->buildDto($data, CreateUserDTO::class, [LowercaseEmailPipe::class]);

    expect($result)->toBeInstanceOf(CreateUserDTO::class)
        ->and($result->email)->toBe('john@example.com')
        ->and($result->name)->toBe('John')
        ->and($result->phone)->toBeNull();
});

test('buildDto builds the DTO from the input without pipelines', function (): void {
    $builder = new TestClassWithDataBuilder();

    $result = $builder->buildDto(['email' => 'Jane@Example.com', 'name' => 'Jane'], CreateUserDTO::class);

    expect($result->email)->toBe('Jane@Example.com');
});

test('buildDto throws exception when the class is not a DTO', function (): void {
    $builder = new TestClassWithDataBuilder();

    // @phpstan-ignore argument.type, argument.templateType
    $builder->buildDto(['name' => 'Bob'], TestPipe::class);
})->throws(InvalidArgumentException::class, 'The DTO class must extend Spatie\LaravelData\Data.');

final class TestClassWithDataBuilder
{

    use DataBuilder;

}

final class TestPipe
{

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function handle(array $data, Closure $next): array
    {
        $data['processed'] = true;
        
        /** @var array<string, mixed> $result */
        $result = $next($data);
        
        return $result;
    }

}

final class TestPipe2
{

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function handle(array $data, Closure $next): array
    {
        $data['processed2'] = true;
        
        /** @var array<string, mixed> $result */
        $result = $next($data);
        
        return $result;
    }

}
