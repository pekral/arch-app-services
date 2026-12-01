<?php

declare(strict_types = 1);

namespace Pekral\Arch\Tests\Fixtures\PHPStan\DataBuilderReturnDtoRule;

use Pekral\Arch\DataBuilder\ArchDataBuilder;

// Invalid: a Data Builder whose public methods return arrays (native, nullable, static and PHPDoc-only; protected methods are not public).
final readonly class ArrayReturningDataBuilder implements ArchDataBuilder
{

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function build(array $data): array
    {
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function buildOrNull(array $data): ?array
    {
        return $data === [] ? null : $data;
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): mixed
    {
        return [];
    }

    public function describe(): string
    {
        return 'valid: a scalar result is not reported';
    }

    /**
     * @return array<string, mixed>
     */
    protected function protectedPayload(): array
    {
        return [];
    }

}
