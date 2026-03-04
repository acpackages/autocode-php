<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumConditionOperator;
use Autocode\Utils\AcJsonUtils;
use Autocode\Models\AcFilter;

/**
 * Represents a single condition for a query or filter.
 *
 * This class defines a single logical comparison, such as `column_name = 'value'`,
 * used within data dictionary definitions. It is typically used to specify conditions
 * for triggers, views, or filtered relationships.
 *
 * @example
 * // Represents the condition: WHERE status = 'active'
 * $condition = AcDDCondition::instanceFromJson([
 *     'key' => 'status',
 *     'operator' => 'equals',
 *     'value' => 'active'
 * ]);
 */
class AcDDCondition
{
    public const KEY_DATABASE_TYPE = 'databaseType';
    public const KEY_KEY = 'key';
    public const KEY_OPERATOR = 'operator';
    public const KEY_VALUE = 'value';

    /**
     * Specifies the target database type for this condition.
     * Allows for database-specific conditions, e.g., 'mysql', 'postgres'.
     */
    #[AcBindJsonProperty(key: self::KEY_DATABASE_TYPE)]
    public string $databaseType = '';

    /**
     * The name of the column (or key) to which the condition applies.
     */
    #[AcBindJsonProperty(key: self::KEY_KEY)]
    public string $key = '';

    /**
     * The comparison operator to be used.
     */
    #[AcBindJsonProperty(key: self::KEY_OPERATOR)]
    public AcEnumConditionOperator $operator = AcEnumConditionOperator::Unknown;

    /**
     * The value to compare against the column's data.
     * The type is mixed and should match the expected data type of the column.
     */
    #[AcBindJsonProperty(key: self::KEY_VALUE)]
    public mixed $value = null;

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Creates a new AcDDCondition instance from an AcFilter object.
     */
    public static function instanceFromFilter(AcFilter $filter): self
    {
        return (new self())->fromFilter($filter);
    }

    /**
     * Factory method – creates and populates a condition from a JSON-like array.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Populates the instance's properties from a JSON-like array.
     *
     * @return $this
     */
    public function fromJson(array $jsonData): self
    {
        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $jsonData
        );

        if (isset($jsonData[self::KEY_OPERATOR]) && is_string($jsonData[self::KEY_OPERATOR])) {
            $operatorValue = AcEnumConditionOperator::fromValue($jsonData[self::KEY_OPERATOR]);
            if ($operatorValue !== null) {
                $this->operator = $operatorValue;
            }
        }

        return $this;
    }

    /**
     * Populates this instance from an AcFilter object.
     *
     * @return $this
     */
    public function fromFilter(AcFilter $filter): self
    {
        $this->key = $filter->key ?? '';
        $this->operator = $filter->operator;
        $this->value = $filter->value;

        return $this;
    }

    /**
     * Serializes the current condition instance to a JSON-compatible array.
     */
    public function toJson(): array
    {
        $result = AcJsonUtils::getJsonDataFromInstance($this);

        // Override operator with its string value
        $result[self::KEY_OPERATOR] = $this->operator->value;

        return $result;
    }

    /**
     * Returns a pretty-printed JSON string representation of the condition.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}