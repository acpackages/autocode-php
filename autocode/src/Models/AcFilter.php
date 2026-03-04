<?php

namespace Autocode\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumConditionOperator; // assuming you have this enum in PHP

class AcFilter
{
    public const KEY_KEY = 'key';
    public const KEY_OPERATOR = 'operator';
    public const KEY_VALUE = 'value';

    public string $key = '';

    #[AcBindJsonProperty(key: self::KEY_OPERATOR)]
    public AcEnumConditionOperator $operator = AcEnumConditionOperator::Unknown;

    #[AcBindJsonProperty(key: self::KEY_VALUE)]
    public mixed $value = null;

    public function __construct()
    {
        // empty constructor - properties have defaults
    }

    /**
     * Named constructor / factory method
     */
    public static function instanceWithValues(
        string $key,
        AcEnumConditionOperator $operator,
        mixed $value
    ): self {
        $instance = new self();
        $instance->key = $key;
        $instance->operator = $operator;
        $instance->value = $value;
        return $instance;
    }

    /**
     * Factory method to create from JSON array
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Fill object from JSON-like array
     */
    public function fromJson(array $jsonData): self
    {
        if (isset($jsonData[self::KEY_OPERATOR])) {
            $this->operator = AcEnumConditionOperator::fromValue(
                $jsonData[self::KEY_OPERATOR]
            );
            unset($jsonData[self::KEY_OPERATOR]);
        }

        // Assuming you have a helper similar to AcJsonUtils.setInstancePropertiesFromJsonData
        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $jsonData
        );

        return $this;
    }

    /**
     * Convert object to JSON-compatible array
     */
    public function toJson(): array
    {
        $result = AcJsonUtils::getJsonDataFromInstance($this);

        // Override operator with its string value
        $result[self::KEY_OPERATOR] = $this->operator->value;

        return $result;
    }

    /**
     * Deep clone
     */
    public function clone(): self
    {
        return self::instanceFromJson($this->toJson());
    }

    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}