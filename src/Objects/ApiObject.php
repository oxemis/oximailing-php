<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;
use stdClass;

/**
 * Base class of the objects built from the answers of the API.
 *
 * Mapping is tolerant: keys are matched without case, unknown keys are ignored, missing or
 * null fields keep their default value. The original data stays available with getRawData().
 *
 * @phpstan-consistent-constructor
 */
abstract class ApiObject
{
    /** @var array<array-key, mixed> */
    private array $rawData = [];

    /**
     * Builds the object from a decoded JSON object (stdClass).
     *
     * @param stdClass $s
     * @return static
     */
    public static function mapFromStdClass(stdClass $s)
    {
        return static::fromData(Data::of($s));
    }

    /**
     * Builds the object from a decoded JSON object (associative array).
     *
     * @param array<array-key, mixed> $data
     * @return static
     */
    public static function fromArray(array $data): static
    {
        return static::fromData(Data::of($data));
    }

    /**
     * @internal
     */
    public static function fromData(Data $data): static
    {
        $o = new static();
        $o->rawData = $data->toArray();
        $o->hydrate($data);
        return $o;
    }

    /**
     * Fills the object from the data of the API.
     */
    abstract protected function hydrate(Data $data): void;

    /**
     * Data received from the API, as an associative array with its original keys
     * (useful for fields added to the API after this version of the library).
     *
     * @return array<array-key, mixed>
     */
    public function getRawData(): array
    {
        return $this->rawData;
    }
}
