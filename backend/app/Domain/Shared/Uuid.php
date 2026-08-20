<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * Base for identity value objects. Kept framework free: generation of new
 * identifiers happens in the Application or Infrastructure layer, the
 * Domain only validates and compares the string it is handed.
 *
 * @phpstan-consistent-constructor
 */
abstract class Uuid
{
    private const PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    protected function __construct(private readonly string $value) {}

    public static function fromString(string $value): static
    {
        if (! preg_match(self::PATTERN, $value)) {
            throw new InvalidArgumentException(sprintf(
                '"%s" is not a valid identifier for %s.',
                $value,
                static::class,
            ));
        }

        return new static($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $other::class === static::class && $other->value === $this->value;
    }
}
