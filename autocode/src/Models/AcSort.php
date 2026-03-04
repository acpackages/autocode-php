<?php

namespace Autocode\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumSortOrder;
use Autocode\Utils\AcJsonUtils;

class AcSort
{
    public const KEY_KEY = 'key';
    public const KEY_ORDER = 'order';

    public string $key = '';

    #[AcBindJsonProperty(key: self::KEY_ORDER)]
    public AcEnumSortOrder $order = AcEnumSortOrder::NONE;

    public function __construct()
    {
        // empty constructor - properties have defaults
    }

    /**
     * Factory method - create from JSON array
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Factory method - create with explicit values
     */
    public static function instanceWithValues(
        string $key,
        AcEnumSortOrder $order
    ): self {
        $instance = new self();
        $instance->key = $key;
        $instance->order = $order;
        return $instance;
    }

    /**
     * Deep clone via JSON round-trip
     */
    public function clone(): self
    {
        return self::instanceFromJson($this->toJson());
    }

    /**
     * Populate object from JSON-like array
     */
    public function fromJson(array $jsonData): self
    {
        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $jsonData
        );

        return $this;
    }

    /**
     * Convert to JSON-compatible array
     */
    public function toJson(): array
    {
        $result = AcJsonUtils::getJsonDataFromInstance($this);

        // Override order with its string value
        $result[self::KEY_ORDER] = $this->order->value;

        return $result;
    }

    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}