<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Domain;

final readonly class JsonCodec
{
    public static function decode(string $json): JsonObject|JsonList|string|int|float|bool|null
    {
        try {
            return self::fromNative(json_decode($json, false, 64, JSON_THROW_ON_ERROR));
        } catch (\JsonException $error) {
            throw new DomainError('veratag_invalid_json', 'Malformed JSON.');
        }
    }

    public static function object(string $json): JsonObject
    {
        $value = self::decode($json);
        if (!$value instanceof JsonObject) {
            throw new DomainError('veratag_invalid_data', 'Expected JSON object.');
        }
        return $value;
    }

    // JSON decoding is the native untyped input boundary.
    private static function fromNative(mixed $value): JsonObject|JsonList|string|int|float|bool|null
    {
        if ($value instanceof \stdClass) {
            $fields = [];
            foreach (get_object_vars($value) as $key => $item) {
                if (!is_string($key)) {
                    throw new DomainError('veratag_invalid_data', 'Numeric object key is not supported.');
                }
                $fields[$key] = self::fromNative($item);
            }
            return new JsonObject($fields);
        }
        if (is_array($value) && array_is_list($value)) {
            return new JsonList(array_map(self::fromNative(...), $value));
        }
        if (is_string($value) || is_int($value) || is_bool($value) || $value === null) {
            return $value;
        }
        if (is_float($value) && is_finite($value)) {
            return $value;
        }
        throw new DomainError('veratag_invalid_data', 'Invalid JSON value.');
    }

    public static function encode(JsonObject|JsonList|string|int|float|bool|null $value): string
    {
        return json_encode(self::toNative($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public static function encodeForHtml(JsonObject $value): string
    {
        // Escape braces only within strings, never structural braces; the template engine performs global parsing later.
        $json = json_encode(self::toNative($value), JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
        $result = preg_replace_callback('/"(?:[^"\\\\]|\\\\.)*"/s', static fn(array $matches): string => str_replace(['{', '}'], ['\u007b', '\u007d'], $matches[0]), $json);
        if ($result === null) {
            throw new DomainError('veratag_json_encode', 'Cannot encode disclosure data.', 500);
        }
        return $result;
    }

    /** @return \stdClass|list<\stdClass|array<array-key, mixed>|scalar|null>|scalar|null */
    private static function toNative(JsonObject|JsonList|string|int|float|bool|null $value): \stdClass|array|string|int|float|bool|null
    {
        if ($value instanceof JsonObject) {
            $out = new \stdClass();
            foreach ($value->fields as $key => $item) {
                $out->{$key} = self::toNative($item);
            }
            return $out;
        }
        if ($value instanceof JsonList) {
            return array_map(self::toNative(...), $value->values);
        }
        return $value;
    }
}
