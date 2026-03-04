<?php

namespace Autocode\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Events\AcEvents;
use Autocode\Utils\AcJsonUtils;

class AcSortOrder
{
    public const KEY_SORT_ORDERS = 'sortOrders';

    #[AcBindJsonProperty(skipInFromJson: true, skipInToJson: true)]
    public AcEvents $events;

    /** @var AcSort[] */
    public array $sortOrders = [];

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
     * Add or update a sort order for a given key
     * If removeIfExist is true (default), removes any previous sort for the same key first.
     * If order is NONE, the sort is effectively removed (unless removeIfExist = false).
     */
    public function addSort(
        string $key,
        AcEnumSortOrder $order,
        bool $removeIfExist = true
    ): self {
        if ($removeIfExist) {
            $this->sortOrders = array_filter(
                $this->sortOrders,
                fn(AcSort $item) => $item->key !== $key
            );
        }

        if ($order !== AcEnumSortOrder::NONE) {
            $this->sortOrders[] = AcSort::instanceWithValues(
                key: $key,
                order: $order
            );
        }

        $this->events->execute('change', [
            'key' => $key,
            'order' => $order,
            'removeIfExist' => $removeIfExist
        ]);

        return $this;
    }

    /**
     * Remove sort order for the given key
     */
    public function removeSort(string $key): self
    {
        $this->sortOrders = array_filter(
            $this->sortOrders,
            fn(AcSort $item) => $item->key !== $key
        );

        $this->events->execute('change', ['key' => $key]);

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
     * Populate from JSON-like array
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData;

        if (isset($json[self::KEY_SORT_ORDERS]) && is_array($json[self::KEY_SORT_ORDERS])) {
            $this->sortOrders = [];
            foreach ($json[self::KEY_SORT_ORDERS] as $item) {
                if (is_array($item)) {
                    $this->sortOrders[] = AcSort::instanceFromJson($item);
                }
            }
            unset($json[self::KEY_SORT_ORDERS]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $this,
            jsonData: $json
        );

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
     * Convert to JSON-compatible array
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}