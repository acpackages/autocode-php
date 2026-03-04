<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use AcDataDictionary\Enums\AcEnumDDColumnType;
use AcDataDictionary\Enums\AcEnumDDColumnProperty;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDDViewColumnProperty;

/**
 * Represents a single column within a database view definition.
 *
 * This class models a column as it appears in a view, including its name, data type,
 * its original source table and column, and any specific properties.
 * It is distinct from a table column as it represents a column in the result set of a query.
 *
 * @example
 * // Example of a view column 'user_name' derived from the 'users' table
 * $viewColumn = AcDDViewColumn::instanceFromJson([
 *     'columnName' => 'user_name',
 *     'columnType' => 'text',
 *     'columnSource' => 'table',
 *     'columnSourceName' => 'users',
 *     'columnSourceOriginalColumn' => 'name'
 * ]);
 */
class AcDDViewColumn
{
    public const KEY_COLUMN_NAME = 'columnName';
    public const KEY_COLUMN_PROPERTIES = 'columnProperties';
    public const KEY_COLUMN_TYPE = 'columnType';
    public const KEY_COLUMN_VALUE = 'columnValue';
    public const KEY_COLUMN_SOURCE = 'columnSource';
    public const KEY_COLUMN_SOURCE_NAME = 'columnSourceName';
    public const KEY_COLUMN_SOURCE_ORIGINAL_COLUMN = 'columnSourceOriginalColumn';

    /**
     * The name of the column as it appears in the view.
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_NAME)]
    public string $columnName = '';

    /**
     * A map of properties that define the view column's behavior.
     * Key is string representation of AcEnumDDColumnProperty, value is AcDDTableColumnProperty.
     *
     * @var array<string, AcDDTableColumnProperty>
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_PROPERTIES)]
    public array $columnProperties = [];

    /**
     * The data type of the column as defined in the view.
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_TYPE)]
    public AcEnumDDColumnType $columnType = AcEnumDDColumnType::Unknown;

    /**
     * The current value of the column (used when representing a record's data).
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_VALUE)]
    public mixed $columnValue = null;

    /**
     * The type of the source for this column's data (e.g., 'table', 'view', 'expression').
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_SOURCE)]
    public string $columnSource = '';

    /**
     * The original source of the data (e.g., 'users.name' or 'other_view.full_name').
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_SOURCE_NAME)]
    public string $columnSourceName = '';

    /**
     * The original column name from the source (e.g., 'name' from 'users.name').
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_SOURCE_ORIGINAL_COLUMN)]
    public string $columnSourceOriginalColumn = '';

    public function __construct()
    {
        // Empty constructor - properties have defaults
    }

    /**
     * Factory: Retrieve a view column definition from the data dictionary.
     * Throws if not found (mimics Dart ! operator).
     */
    public static function getInstance(
        string $viewName,
        string $columnName,
        string $dataDictionaryName = 'default'
    ): self
    {
        $column = AcDataDictionary::getViewColumn(
            viewName: $viewName,
            columnName: $columnName,
            dataDictionaryName: $dataDictionaryName
        );

        if ($column === null) {
            throw new \RuntimeException("Column '$columnName' not found in view '$viewName'");
        }

        return $column;
    }

    /**
     * Factory: Create a new AcDDViewColumn from JSON data.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Populate this view column from JSON data.
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData;

        if (isset($json[self::KEY_COLUMN_PROPERTIES]) && is_array($json[self::KEY_COLUMN_PROPERTIES])) {
            foreach ($json[self::KEY_COLUMN_PROPERTIES] as $key => $value) {
                $property = AcDDTableColumnProperty::instanceFromJson($value);
                $this->columnProperties[$key] = $property;
            }
            unset($json[self::KEY_COLUMN_PROPERTIES]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData($this, $json);
        return $this;
    }

    /**
     * Returns the display title for this column, falling back to column name.
     * Tries to delegate to the source table/view column if possible.
     */
    public function getColumnTitle(): string
    {
        // Check explicit title in properties
        if (isset($this->columnProperties[AcEnumDDColumnProperty::ColumnTitle->value])) {
            $title = $this->columnProperties[AcEnumDDColumnProperty::ColumnTitle->value]->propertyValue;
            if ($title !== null && $title !== '') {
                return $title;
            }
        }

        // Delegate to source table column
        if ($this->columnSource === 'table' &&
            $this->columnSourceName !== '' &&
            $this->columnSourceOriginalColumn !== '') {
            try {
                $sourceColumn = AcDDTableColumn::getInstance(
                    tableName: $this->columnSourceName,
                    columnName: $this->columnSourceOriginalColumn
                );
                return $sourceColumn->getColumnTitle();
            } catch (\Exception $e) {
                // Silent fallback if source not found
            }
        }

        // Delegate to source view column
        if ($this->columnSource === 'view' &&
            $this->columnSourceName !== '' &&
            $this->columnSourceOriginalColumn !== '') {
            try {
                $sourceColumn = AcDDViewColumn::getInstance(
                    viewName: $this->columnSourceName,
                    columnName: $this->columnSourceOriginalColumn
                );
                return $sourceColumn->getColumnTitle();
            } catch (\Exception $e) {
                // Silent fallback
            }
        }

        // Ultimate fallback
        return $this->columnName;
    }

    /**
     * Checks if this column should be included in default search/LIKE queries.
     * Falls back to source column if not explicitly set.
     */
    public function isUseForRowLikeFilter(): bool
    {
        $result = $this->getPropertyBool(AcEnumDDColumnProperty::UseForRowLikeFilter);

        // If not explicitly set, try to delegate to source
        if (!$result) {
            if ($this->columnSource === 'table' &&
                $this->columnSourceName !== '' &&
                $this->columnSourceOriginalColumn !== '') {
                try {
                    $sourceColumn = AcDDTableColumn::getInstance(
                        tableName: $this->columnSourceName,
                        columnName: $this->columnSourceOriginalColumn
                    );
                    return $sourceColumn->isUseForRowLikeFilter();
                } catch (\Exception $e) {
                    // Silent fallback
                }
            }

            if ($this->columnSource === 'view' &&
                $this->columnSourceName !== '' &&
                $this->columnSourceOriginalColumn !== '') {
                try {
                    $sourceColumn = AcDDViewColumn::getInstance(
                        viewName: $this->columnSourceName,
                        columnName: $this->columnSourceOriginalColumn
                    );
                    return $sourceColumn->isUseForRowLikeFilter();
                } catch (\Exception $e) {
                    // Silent fallback
                }
            }
        }

        return $result;
    }

    /**
     * Convert this view column to JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns a pretty-printed JSON representation of the view column.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    private function getPropertyBool(AcEnumDDColumnProperty $property): bool
    {
        $prop = $this->columnProperties[$property->value] ?? null;
        return $prop && $prop->propertyValue === true;
    }
}