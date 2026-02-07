<?php

namespace Autocode\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumLogicalOperator;
use Autocode\Enums\AcEnumConditionOperator;
use Autocode\Utils\AcJsonUtils;
// Assuming you have some kind of event system
use Autocode\Events\AcEvents;

class AcFilterGroup
{
    public const KEY_FILTERS = 'filters';
    public const KEY_FILTER_GROUPS = 'filterGroups';
    public const KEY_OPERATOR = 'operator';

    #[AcBindJsonProperty(skipInFromJson: true, skipInToJson: true)]
    public AcEvents $events;

    /** @var AcFilter[] */
    public array $filters = [];

    /** @var AcFilterGroup[] */
    public array $filterGroups = [];

    #[AcBindJsonProperty(key: self::KEY_OPERATOR)]
    public AcEnumLogicalOperator $operator = AcEnumLogicalOperator::And;

    public function __construct()
    {
        $this->events = new AcEvents();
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
     * Factory method - create with initial values
     */
    public static function instanceWithValues(
        AcEnumLogicalOperator $operator,
        array $filters = []
    ): self {
        $instance = new self();
        $instance->operator = $operator;
        $instance->filters = $filters;
        return $instance;
    }

    /**
     * Add a new filter using individual values
     */
    public function addFilter(
        string $key,
        AcEnumConditionOperator $operator,
        mixed $value
    ): self {
        $filter = AcFilter::instanceWithValues(
            key: $key,
            operator: $operator,
            value: $value
        );

        return $this->addFilterModel($filter);
    }

    /**
     * Add an existing AcFilter instance
     */
    public function addFilterModel(AcFilter $filter): self
    {
        $this->filters[] = $filter;
        $this->events->execute('change', ['filter' => $filter]);
        return $this;
    }

    /**
     * Add an existing AcFilterGroup instance
     */
    public function addFilterGroupModel(AcFilterGroup $filterGroup): self
    {
        $this->filterGroups[] = $filterGroup;
        $this->events->execute('change', ['filterGroup' => $filterGroup]);
        return $this;
    }

    /**
     * Clear all filters and filter groups
     */
    public function clear(): self
    {
        $this->filters = [];
        $this->filterGroups = [];
        $this->events->execute('change', [[]]);
        return $this;
    }

    /**
     * Deep clone via JSON round-trip
     */
    public function clone(): self
    {
        return self::instanceFromJson($this->toJson());
    }

    /**
     * Populate object from JSON-like array (with recursive support)
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData; // copy

        // Handle filters list
        if (isset($json[self::KEY_FILTERS]) && is_array($json[self::KEY_FILTERS])) {
            $this->filters = [];
            foreach ($json[self::KEY_FILTERS] as $item) {
                if (is_array($item)) {
                    $this->filters[] = AcFilter::instanceFromJson($item);
                }
            }
            unset($json[self::KEY_FILTERS]);
        }

        // Handle nested filter groups (recursive)
        if (isset($json[self::KEY_FILTER_GROUPS]) && is_array($json[self::KEY_FILTER_GROUPS])) {
            $this->filterGroups = [];
            foreach ($json[self::KEY_FILTER_GROUPS] as $item) {
                if (is_array($item)) {
                    $this->filterGroups[] = AcFilterGroup::instanceFromJson($item);
                }
            }
            unset($json[self::KEY_FILTER_GROUPS]);
        }

        // Handle operator
        if (isset($json[self::KEY_OPERATOR])) {
            $this->operator = AcEnumLogicalOperator::fromValue($json[self::KEY_OPERATOR]);
            unset($json[self::KEY_OPERATOR]);
        }

        // Set remaining properties
        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $json
        );

        return $this;
    }

    /**
     * Check if this group (or any nested group) contains any filters
     */
    public function hasFilters(): bool
    {
        if (!empty($this->filters)) {
            return true;
        }

        foreach ($this->filterGroups as $group) {
            if ($group->hasFilters()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Set or update a filter by key (upsert behavior)
     */
    public function setFilter(
        string $key,
        AcEnumConditionOperator $operator,
        mixed $value
    ): self {
        foreach ($this->filters as $filter) {
            if ($filter->key === $key) {
                $filter->operator = $operator;
                $filter->value = $value;
                $this->events->execute('change', [
                    'key' => $key,
                    'operator' => $operator,
                    'value' => $value
                ]);
                return $this;
            }
        }

        // Not found → add new
        $this->addFilter($key, $operator, $value);
        return $this;
    }

    /**
     * Subscribe to events (returns subscription ID)
     */
    public function on(string $event, callable $callback): string
    {
        return $this->events->subscribe($event, $callback);
    }

    /**
     * Unsubscribe from events
     */
    public function off(?string $event = null, ?callable $callback = null, ?string $subscriptionId = null): void
    {
        $this->events->unsubscribe(
            key: $event,
            callback: $callback,
            subscriptionId: $subscriptionId
        );
    }

    /**
     * Convert to JSON-compatible array (with recursion)
     */
    public function toJson(): array
    {
        $result = AcJsonUtils::getJsonDataFromInstance($this);

        // Explicitly override operator with string value
        $result[self::KEY_OPERATOR] = $this->operator->value;

        return $result;
    }

    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}