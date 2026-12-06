<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class JsonObject
{
    /** @param array<string, JsonObject|JsonList|string|int|float|bool|null> $fields */
    public function __construct(public array $fields)
    {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->fields);
    }

    public function get(string $key): JsonObject|JsonList|string|int|float|bool|null
    {
        if (!$this->has($key)) {
            throw new DomainError('veratag_invalid_data', 'Missing field: ' . $key);
        }
        return $this->fields[$key];
    }

    public function object(string $key): self
    {
        $value = $this->get($key);
        if (!$value instanceof self) {
            throw new DomainError('veratag_invalid_data', 'Expected object: ' . $key);
        }
        return $value;
    }

    public function list(string $key): JsonList
    {
        $value = $this->get($key);
        if (!$value instanceof JsonList) {
            throw new DomainError('veratag_invalid_data', 'Expected list: ' . $key);
        }
        return $value;
    }

    public function string(string $key): string
    {
        $value = $this->get($key);
        if (!is_string($value)) {
            throw new DomainError('veratag_invalid_data', 'Expected string: ' . $key);
        }
        return $value;
    }

    public function nullableString(string $key): ?string
    {
        return $this->get($key) === null ? null : $this->string($key);
    }

    public function integer(string $key): int
    {
        $value = $this->get($key);
        if (!is_int($value)) {
            throw new DomainError('veratag_invalid_data', 'Expected integer: ' . $key);
        }
        return $value;
    }

    public function nullableInteger(string $key): ?int
    {
        return $this->get($key) === null ? null : $this->integer($key);
    }

    public function boolean(string $key): bool
    {
        $value = $this->get($key);
        if (!is_bool($value)) {
            throw new DomainError('veratag_invalid_data', 'Expected boolean: ' . $key);
        }
        return $value;
    }

    public function nullableBoolean(string $key): ?bool
    {
        return $this->get($key) === null ? null : $this->boolean($key);
    }

    public function with(string $key, JsonObject|JsonList|string|int|float|bool|null $value): self
    {
        $fields = $this->fields;
        $fields[$key] = $value;
        return new self($fields);
    }

    public function without(string $key): self
    {
        $fields = $this->fields;
        unset($fields[$key]);
        return new self($fields);
    }
}
