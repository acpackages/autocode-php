<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumLogicalOperator;
use Autocode\Enums\AcEnumConditionOperator;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDDCondition;
use Autocode\Models\AcFilter;
use Autocode\Models\AcFilterGroup;

/**
 * Represents a group of conditions linked by a logical operator.
 *
 * This class allows for the construction of complex, nested query conditions
 * by grouping AcDDCondition and other AcDDConditionGroup objects.
 * This enables creating expressions like `(condition1 AND condition2) OR condition3`.
 *
 * @example
 * // Represents: (age > 18 AND city = 'New York')
 * $group = (new AcDDConditionGroup())
 *     ->setOperator(AcEnumLogicalOperator::And)
 *     ->addCondition('age', AcEnumConditionOperator::GREATER_THAN, 18)
 *     ->addCondition('city', AcEnumConditionOperator::EQUALS, 'New York');
 */
class AcDDConditionGroup
{
    public const KEY_DATABASE_TYPE = 'databaseType';
    public const KEY_CONDITIONS = 'conditions';
    public const KEY_OPERATOR = 'operator';

    /**
     * Specifies the target database type for this condition group.
     * Allows for database-specific logic, e.g., 'mysql', 'postgres'.
     */
    #[AcBindJsonProperty(key: self::KEY_DATABASE_TYPE)]
    public string $databaseType = '';

    /**
     * List of conditions or nested condition groups.
     * Contains instances of AcDDCondition and/or AcDDConditionGroup.
     *
     * @var array<AcDDCondition|AcDDConditionGroup>
     */
    public array $conditions = [];

    /**
     * The logical operator that joins the items in the conditions list.
     */
    #[AcBindJsonProperty(key: self::KEY_OPERATOR)]
    public AcEnumLogicalOperator $operator = AcEnumLogicalOperator::UNKNOWN;

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Factory: Creates a new AcDDConditionGroup from an AcFilterGroup.
     */
    public static function instanceFromFilterGroup(AcFilterGroup $filterGroup): self
    {
        $group = new self();
        $group->fromFilterGroup($filterGroup);
        return $group;
    }

    /**
     * Factory: Creates and populates a condition group from JSON-like array.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Adds a simple condition to this group.
     */
    public function addCondition(
        string $key,
        AcEnumConditionOperator $operator,
        mixed $value
    ): self {
        $this->conditions[] = AcDDCondition::instanceFromJson([
            AcDDCondition::KEY_KEY => $key,
            AcDDCondition::KEY_OPERATOR => $operator->value,
            AcDDCondition::KEY_VALUE => $value,
        ]);

        return $this;
    }

    /**
     * Adds a condition from an existing AcFilter.
     */
    public function addConditionFromFilter(AcFilter $filter): self
    {
        $this->conditions[] = AcDDCondition::instanceFromFilter($filter);
        return $this;
    }

    /**
     * Adds all conditions from an AcFilterGroup (including nested groups).
     */
    public function addConditionsFromFilterGroup(AcFilterGroup $filterGroup): self
    {
        foreach ($filterGroup->filters as $filter) {
            $this->addConditionFromFilter($filter);
        }

        foreach ($filterGroup->filterGroups as $childGroup) {
            $this->conditions[] = self::instanceFromFilterGroup($childGroup);
        }

        return $this;
    }

    /**
     * Adds a nested condition group.
     */
    public function addConditionGroup(
        array $conditions,
        AcEnumLogicalOperator $operator = AcEnumLogicalOperator::And
    ): self {
        $group = self::instanceFromJson([
            self::KEY_CONDITIONS => $conditions,
            self::KEY_OPERATOR => $operator->value,
        ]);

        $this->conditions[] = $group;
        return $this;
    }

    /**
     * Populates this instance from an AcFilterGroup.
     */
    public function fromFilterGroup(AcFilterGroup $filterGroup): self
    {
        $this->operator = $filterGroup->operator;
        $this->conditions = [];

        foreach ($filterGroup->filters as $filter) {
            $this->conditions[] = AcDDCondition::instanceFromFilter($filter);
        }

        foreach ($filterGroup->filterGroups as $childGroup) {
            $this->conditions[] = self::instanceFromFilterGroup($childGroup);
        }

        return $this;
    }

    /**
     * Populates the instance from a JSON-like array (handles polymorphism).
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData;

        if (isset($json[self::KEY_CONDITIONS]) && is_array($json[self::KEY_CONDITIONS])) {
            $this->conditions = [];
            foreach ($json[self::KEY_CONDITIONS] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                // Nested group if it has 'conditions' key
                if (isset($item[self::KEY_CONDITIONS])) {
                    $this->conditions[] = self::instanceFromJson($item);
                }
                // Simple condition if it has 'key'
                elseif (isset($item[AcDDCondition::KEY_KEY])) {
                    $this->conditions[] = AcDDCondition::instanceFromJson($item);
                }
            }
            unset($json[self::KEY_CONDITIONS]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $json
        );

        return $this;
    }

    /**
     * Serializes this group to a JSON-compatible array.
     */
    public function toJson(): array
    {
        $result = AcJsonUtils::getJsonDataFromInstance($this);

        // Override operator with string value
        $result[self::KEY_OPERATOR] = $this->operator->value;

        return $result;
    }

    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}