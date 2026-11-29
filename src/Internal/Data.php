<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Internal;

use DateTime;
use DateTimeZone;
use Exception;
use Oxemis\OxiMailing\Configuration;
use stdClass;

/**
 * Tolerant, case-insensitive reader of a JSON object decoded by the API.
 *
 * Missing keys, null values and unexpected types fall back to the given default: an object
 * built from an API answer never fails on a field that is absent, null or of another type.
 *
 * @internal
 */
final class Data
{
    /** @var array<string, mixed> values indexed by lower-cased key */
    private array $values = [];

    /** @var array<array-key, mixed> original data */
    private array $raw;

    /**
     * @param array<array-key, mixed> $raw
     */
    public function __construct(array $raw = [])
    {
        $this->raw = $raw;
        foreach ($raw as $key => $value) {
            $this->values[strtolower((string)$key)] = $value;
        }
    }

    /** Builds a reader from any decoded JSON value (array or stdClass; anything else gives an empty reader). */
    public static function of(mixed $value): self
    {
        $value = self::normalize($value);
        return new self(is_array($value) ? $value : []);
    }

    /**
     * Reads a JSON array of objects.
     *
     * @return list<Data>
     */
    public static function listOf(mixed $value): array
    {
        $value = self::normalize($value);
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        foreach ($value as $item) {
            $result[] = self::of($item);
        }
        return $result;
    }

    /** Converts stdClass objects (recursively) to associative arrays. */
    public static function normalize(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $value = get_object_vars($value);
        }
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::normalize($item);
            }
        }
        return $value;
    }

    /** @return array<array-key, mixed> original data, with its original keys */
    public function toArray(): array
    {
        return $this->raw;
    }

    public function has(string $key): bool
    {
        return array_key_exists(strtolower($key), $this->values);
    }

    public function isNull(string $key): bool
    {
        return $this->raw($key) === null;
    }

    public function raw(string $key): mixed
    {
        return $this->values[strtolower($key)] ?? null;
    }

    public function string(string $key, string $default = ""): string
    {
        return $this->nullableString($key) ?? $default;
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->raw($key);
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }
        if (is_bool($value)) {
            return $value ? "1" : "0";
        }
        return null;
    }

    public function int(string $key, int $default = 0): int
    {
        return $this->nullableInt($key) ?? $default;
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->raw($key);
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value)) {
            return (int)$value;
        }
        if (is_string($value) && is_numeric(trim($value))) {
            return (int)trim($value);
        }
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        return null;
    }

    public function float(string $key, float $default = 0.0): float
    {
        $value = $this->raw($key);
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        if (is_string($value) && is_numeric(trim($value))) {
            return (float)trim($value);
        }
        return $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return $this->nullableBool($key) ?? $default;
    }

    public function nullableBool(string $key): ?bool
    {
        $value = $this->raw($key);
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        if (is_string($value)) {
            $value = strtolower(trim($value));
            if (in_array($value, ["1", "true", "yes", "on"], true)) {
                return true;
            }
            if (in_array($value, ["0", "false", "no", "off", ""], true)) {
                return false;
            }
        }
        return null;
    }

    /** Reads a nested object. */
    public function data(string $key): self
    {
        return self::of($this->raw($key));
    }

    /**
     * Reads a nested array of objects.
     *
     * @return list<Data>
     */
    public function dataList(string $key): array
    {
        return self::listOf($this->raw($key));
    }

    /**
     * Reads a nested array of scalars as strings.
     *
     * @return list<string>
     */
    public function stringList(string $key): array
    {
        $value = $this->raw($key);
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        foreach ($value as $item) {
            if (is_scalar($item)) {
                $result[] = (string)$item;
            }
        }
        return $result;
    }

    /**
     * Reads a nested value as an associative array (null if absent or not an object/array).
     *
     * @return array<array-key, mixed>|null
     */
    public function nullableArray(string $key): ?array
    {
        $value = self::normalize($this->raw($key));
        return is_array($value) ? $value : null;
    }

    /**
     * Reads a comma-separated list of integers ("12,13") or a JSON array of integers.
     *
     * @return list<int>
     */
    public function intList(string $key): array
    {
        $value = $this->raw($key);
        if (is_int($value)) {
            return [$value];
        }
        if (is_string($value)) {
            $value = explode(",", $value);
        }
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        foreach ($value as $item) {
            if (is_int($item)) {
                $result[] = $item;
            } elseif (is_string($item) && is_numeric(trim($item))) {
                $result[] = (int)trim($item);
            }
        }
        return $result;
    }

    /**
     * Reads an instant (RFC 3339, or "Y-m-d H:i:s" in the time zone of the API).
     * Returns null when the value is absent, empty, "0000-00-00..." or unreadable.
     */
    public function instant(string $key): ?DateTime
    {
        return self::parseInstant($this->nullableString($key));
    }

    /**
     * Reads a calendar day ("YYYY-MM-DD", possibly followed by a time that is ignored):
     * the day at 00:00, time zone of the API (Paris).
     */
    public function day(string $key): ?DateTime
    {
        return self::parseDay($this->nullableString($key));
    }

    /** Reads a day ("YYYY-MM-DD") as a day, anything longer as an instant. */
    public function dayOrInstant(string $key): ?DateTime
    {
        $value = $this->nullableString($key);
        if (!is_null($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) === 1) {
            return self::parseDay($value);
        }
        return self::parseInstant($value);
    }

    public static function parseInstant(?string $value): ?DateTime
    {
        if (is_null($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === "" || str_starts_with($value, "0000-00-00")) {
            return null;
        }
        try {
            if (preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $value) === 1) {
                return new DateTime($value);
            }
            return new DateTime($value, new DateTimeZone(Configuration::API_TIMEZONE));
        } catch (Exception) {
            return null;
        }
    }

    public static function parseDay(?string $value): ?DateTime
    {
        if (is_null($value) || preg_match('/^\s*(\d{4}-\d{2}-\d{2})/', $value, $matches) !== 1) {
            return null;
        }
        if (str_starts_with($matches[1], "0000")) {
            return null;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $matches[1], new DateTimeZone(Configuration::API_TIMEZONE));
        return $date === false ? null : $date;
    }
}
