<?php

namespace AcDataDictionary\Models;
use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumSqlDatabaseType;
use AcDataDictionary\Enums\AcEnumDDTableProperty;
use AcDataDictionary\Enums\AcEnumDDTableConstraint;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDDTableProperty;
use AcDataDictionary\Models\AcDDRelationship;
use AcDataDictionary\Models\AcDDConfig;

/**
 * Represents a database table definition from a data dictionary.
 *
 * This class models a table, including its name, a list of its columns (`AcDDTableColumn`),
 * and a list of its special properties (`AcDDTableProperty`). It serves as the primary object
 * for table-level operations and for generating SQL statements related to the table.
 */
class AcDDTable
{
    public const KEY_TABLE_COLUMNS = 'tableColumns';
    public const KEY_TABLE_NAME = 'tableName';
    public const KEY_TABLE_PROPERTIES = 'tableProperties';

    /**
     * A list of column objects belonging to this table.
     *
     * @var AcDDTableColumn[]
     */
    #[AcBindJsonProperty(key: self::KEY_TABLE_COLUMNS)]
    public array $tableColumns = [];

    /**
     * The name of the database table.
     */
    #[AcBindJsonProperty(key: self::KEY_TABLE_NAME)]
    public string $tableName = '';

    /**
     * A list of special properties or metadata for this table.
     *
     * @var AcDDTableProperty[]
     */
    #[AcBindJsonProperty(key: self::KEY_TABLE_PROPERTIES)]
    public array $tableProperties = [];

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Factory method to create an AcDDTable instance from JSON data.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Factory method to retrieve a table definition from the data dictionary.
     * Returns an empty instance if not found.
     */
    public static function getInstance(
        string $tableName,
        string $dataDictionaryName = 'default'
    ): self {
        return AcDataDictionary::getTable(
            tableName: $tableName,
            dataDictionaryName: $dataDictionaryName
        ) ?? new self();
    }

    /**
     * Static helper to generate a DROP TABLE statement.
     */
    public static function getDropTableStatement(
        string $tableName,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        return "DROP TABLE IF EXISTS `$tableName`;";
    }

    /**
     * Finds a column in this table by its name.
     */
    public function getColumn(string $columnName): ?AcDDTableColumn
    {
        foreach ($this->tableColumns as $column) {
            if ($column->columnName === $columnName) {
                return $column;
            }
        }
        return null;
    }

    /**
     * Gets a list of all column names in this table.
     *
     * @return string[]
     */
    public function getColumnNames(): array
    {
        return array_map(fn($column) => $column->columnName, $this->tableColumns);
    }

    /**
     * Generates a SQL CREATE TABLE statement for this table.
     */
    public function getCreateTableStatement(
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        $columnDefinitions = [];

        foreach ($this->tableColumns as $column) {
            $def = $column->getColumnDefinitionForStatement(databaseType: $databaseType);
            if ($def !== '') {
                $columnDefinitions[] = $def;
            }
        }

        // Add timestamp columns from global config if defined
        if (AcDDConfig::$insertTimestampColumnKey !== '') {
            $columnDefinitions[] = AcDDConfig::$insertTimestampColumnKey . " TEXT DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))";
        }
        if (AcDDConfig::$updateTimestampColumnKey !== '') {
            $columnDefinitions[] = AcDDConfig::$updateTimestampColumnKey . " TEXT";
        }
        if (AcDDConfig::$deleteTimestampColumnKey !== '') {
            $columnDefinitions[] = AcDDConfig::$deleteTimestampColumnKey . " TEXT";
        }

        // Add composite constraints from table properties
        foreach ($this->tableProperties as $property) {
            if ($property->propertyName === AcEnumDDTableProperty::Constraints) {
                foreach ($property->propertyValue as $constraint) {
                    if (isset($constraint['type']) && $constraint['type'] === AcEnumDDTableConstraint::CompositeUniqueKey) {
                        $columnDefinitions[] = "UNIQUE (" . $constraint['value'] . ")";
                    }
                }
            }
        }

        // Add foreign key constraints
        foreach ($this->getForeignKeyRelationships() as $relationship) {
            $constraint = "FOREIGN KEY ({$relationship->destinationColumn}) REFERENCES {$relationship->sourceTable}({$relationship->sourceColumn})";
            if ($relationship->cascadeDeleteDestination) {
                $constraint .= " ON DELETE CASCADE";
            }
            $columnDefinitions[] = $constraint;
        }

        $columnsSql = implode(', ', $columnDefinitions);
        return "CREATE TABLE IF NOT EXISTS `$this->tableName` ($columnsSql);";
    }

    /**
     * Gets the name of the primary key column (first one found).
     */
    public function getPrimaryKeyColumnName(): string
    {
        $pkColumn = $this->getPrimaryKeyColumn();
        return $pkColumn ? $pkColumn->columnName : '';
    }

    /**
     * Gets the first primary key column object.
     */
    public function getPrimaryKeyColumn(): ?AcDDTableColumn
{
    $pks = $this->getPrimaryKeyColumns();
    return reset($pks) ?: null;   // reset returns first element or false
}

    /**
     * Gets all columns that are part of the primary key.
     *
     * @return AcDDTableColumn[]
     */
    public function getPrimaryKeyColumns(): array
    {
        return array_filter($this->tableColumns, fn($col) => $col->isPrimaryKey());
    }

    /**
     * Gets names of columns used for search queries (LIKE filters).
     *
     * @return string[]
     */
    public function getSearchQueryColumnNames(): array
    {
        return array_map(fn($col) => $col->columnName, $this->getSearchQueryColumns());
    }

    /**
     * Gets columns marked for search queries.
     *
     * @return AcDDTableColumn[]
     */
    public function getSearchQueryColumns(): array
    {
        return array_filter($this->tableColumns, fn($col) => $col->isUseForRowLikeFilter());
    }

    /**
     * Gets all columns that are foreign keys.
     *
     * @return AcDDTableColumn[]
     */
    public function getForeignKeyColumns(): array
    {
        return array_filter($this->tableColumns, fn($col) => $col->isForeignKey());
    }

    /**
     * Gets foreign key relationships where this table is the destination.
     *
     * @return AcDDRelationship[]
     */
    public function getForeignKeyRelationships(): array
    {
        $result = [];
        $dictionary = AcDataDictionary::getInstance();

        foreach ($dictionary->relationships as $relData) {
            if (isset($relData[AcDDRelationship::KEY_DESTINATION_TABLE]) &&
                $relData[AcDDRelationship::KEY_DESTINATION_TABLE] === $this->tableName) {
                $result[] = AcDDRelationship::instanceFromJson($relData);
            }
        }

        return $result;
    }

    /**
     * Gets the plural name of the table (from properties or falls back to tableName).
     */
    public function getPluralName(): string
    {
        foreach ($this->tableProperties as $property) {
            if ($property->propertyName === AcEnumDDTableProperty::PluralName) {
                return $property->propertyValue;
            }
        }
        return $this->tableName;
    }

    /**
     * Gets the singular name of the table (from properties or falls back to tableName).
     */
    public function getSingularName(): string
    {
        foreach ($this->tableProperties as $property) {
            if ($property->propertyName === AcEnumDDTableProperty::SingularName) {
                return $property->propertyValue;
            }
        }
        return $this->tableName;
    }

    /**
     * Gets columns marked for SELECT DISTINCT queries.
     *
     * @return AcDDTableColumn[]
     */
    public function getSelectDistinctColumns(): array
    {
        return array_filter($this->tableColumns, fn($col) => $col->isSelectDistinct());
    }

    /**
     * Returns the name to use in FROM clause (view name if defined, otherwise table name).
     */
    public function getSelectQueryFromName(): string
    {
        $viewName = $this->getSqlViewName();
        return $viewName !== '' ? $viewName : $this->tableName;
    }

    /**
     * Gets the SQL view name from table properties (if defined).
     */
    public function getSqlViewName(): string
    {
        foreach ($this->tableProperties as $property) {
            if ($property->propertyName === AcEnumDDTableProperty::SqlViewName) {
                return $property->propertyValue;
            }
        }
        return '';
    }

    /**
     * Checks if the table has a column with the given name.
     */
    public function hasColumn(string $columnName): bool
    {
        foreach ($this->tableColumns as $col) {
            if ($col->columnName === $columnName) {
                return true;
            }
        }
        return false;
    }

    /**
     * Populates this instance from JSON data (handles nested columns and properties).
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData;

        // Handle tableColumns (map of columnName => columnData)
        if (isset($json[self::KEY_TABLE_COLUMNS]) && is_array($json[self::KEY_TABLE_COLUMNS])) {
            foreach ($json[self::KEY_TABLE_COLUMNS] as $columnName => $columnData) {
                $column = AcDDTableColumn::instanceFromJson($columnData);
                $column->table = $this; // Set back-reference
                $this->tableColumns[] = $column;
            }
            unset($json[self::KEY_TABLE_COLUMNS]);
        }

        // Handle tableProperties
        if (isset($json[self::KEY_TABLE_PROPERTIES]) && is_array($json[self::KEY_TABLE_PROPERTIES])) {
            foreach ($json[self::KEY_TABLE_PROPERTIES] as $propertyData) {
                $this->tableProperties[] = AcDDTableProperty::instanceFromJson($propertyData);
            }
            unset($json[self::KEY_TABLE_PROPERTIES]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData($this, $json);
        return $this;
    }

    /**
     * Serializes this table to a JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns a pretty-printed JSON representation.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}