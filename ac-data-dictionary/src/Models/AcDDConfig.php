<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;

/**
 * Represents configuration settings for a data dictionary table.
 *
 * This class holds settings related to timestamp columns and soft delete behavior,
 * commonly used in data dictionary definitions to manage automatic timestamps
 * and logical deletion.
 */
class AcDDConfig
{
    public const KEY_INSERT_TIMESTAMP_COLUMN_KEY = 'insertTimestampColumnKey';
    public const KEY_UPDATE_TIMESTAMP_COLUMN_KEY = 'updateTimestampColumnKey';
    public const KEY_DELETE_TIMESTAMP_COLUMN_KEY = 'deleteTimestampColumnKey';
    public const KEY_SOFT_DELETE_ROWS = 'softDeleteRows';

    /**
     * Whether rows should be soft-deleted (marked as deleted instead of physically removed).
     */
    #[AcBindJsonProperty(key: self::KEY_SOFT_DELETE_ROWS)]
    public bool $softDeleteRows = false;

    /**
     * Name of the column that automatically stores the creation timestamp.
     */
    #[AcBindJsonProperty(key: self::KEY_INSERT_TIMESTAMP_COLUMN_KEY)]
    public string $insertTimestampColumnKey = '';

    /**
     * Name of the column that automatically stores the last update timestamp.
     */
    #[AcBindJsonProperty(key: self::KEY_UPDATE_TIMESTAMP_COLUMN_KEY)]
    public string $updateTimestampColumnKey = '';

    /**
     * Name of the column that stores the deletion timestamp (for soft deletes).
     */
    #[AcBindJsonProperty(key: self::KEY_DELETE_TIMESTAMP_COLUMN_KEY)]
    public string $deleteTimestampColumnKey = '';

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Factory method to create an instance from a JSON-like array.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData(
            instance: $instance,
            jsonData: $jsonData
        );
        return $instance;
    }

    /**
     * Converts the config to a JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns a pretty-printed JSON representation of the config.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}