<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use AcDataDictionary\Enums\AcEnumDDColumnType;
use AcDataDictionary\Enums\AcEnumDDColumnProperty;
use Autocode\Enums\AcEnumSqlDatabaseType;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumnProperty;
use AcDataDictionary\Models\AcDDRelationship;

/**
 * Represents a single column within a database table definition.
 *
 * This class models all metadata for a column, including its name, data type,
 * default value, and a rich set of properties that define its behavior
 * (e.g. primary key, auto-increment, nullability). It also provides methods
 * to generate SQL definitions for the column.
 */
class AcDDTableColumn
{
    public const KEY_COLUMN_NAME = 'columnName';
    public const KEY_COLUMN_PROPERTIES = 'columnProperties';
    public const KEY_COLUMN_TYPE = 'columnType';
    public const KEY_COLUMN_VALUE = 'columnValue';

    /**
     * The name of the database column.
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_NAME)]
    public string $columnName = '';

    /**
     * A map of properties that define the column's behavior and metadata.
     * Key is string representation of AcEnumDDColumnProperty, value is AcDDTableColumnProperty.
     *
     * @var array<string, AcDDTableColumnProperty>
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_PROPERTIES)]
    public array $columnProperties = [];

    /**
     * The data type of the column.
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_TYPE)]
    public AcEnumDDColumnType $columnType = AcEnumDDColumnType::Text;

    /**
     * The current value of the column (used when representing a record's data).
     */
    #[AcBindJsonProperty(key: self::KEY_COLUMN_VALUE)]
    public mixed $columnValue = null;

    /**
     * Back-reference to the parent table containing this column.
     * Populated during table deserialization.
     */
    #[AcBindJsonProperty(skipInFromJson: true, skipInToJson: true)]
    public ?AcDDTable $table = null;

    public function __construct()
    {
        // Empty constructor - properties have defaults
    }

    /**
     * Factory: Retrieve a column definition from the data dictionary.
     * Throws if not found (mimics Dart ! operator behavior).
     */
    public static function getInstance(
        string $tableName,
        string $columnName,
        string $dataDictionaryName = 'default'
    ): self {
        $column = AcDataDictionary::getTableColumn(
            tableName: $tableName,
            columnName: $columnName,
            dataDictionaryName: $dataDictionaryName
        );

        if ($column === null) {
            throw new \RuntimeException("Column '$columnName' not found in table '$tableName'");
        }

        return $column;
    }

    /**
     * Factory: Create a new AcDDTableColumn from JSON data.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Static helper: Generate ALTER TABLE DROP COLUMN statement.
     */
    public static function getDropColumnStatement(
        string $tableName,
        string $columnName,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        return "ALTER TABLE `$tableName` DROP COLUMN `$columnName`;";
    }

    public function checkInAutoNumber(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::CheckInAutoNumber);
    }

    public function checkInModify(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::CheckInModify);
    }

    public function checkInSave(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::CheckInSave);
    }

    public function getAutoNumberLength(): int
    {
        return $this->getPropertyInt(AcEnumDDColumnProperty::AutoNumberLength);
    }

    public function getAutoNumberPrefix(): string
    {
        return $this->getPropertyString(AcEnumDDColumnProperty::AutoNumberPrefix);
    }

    public function getAutoNumberPrefixLength(): int
    {
        return strlen($this->getAutoNumberPrefix());
    }

    public function getDefaultValue(): mixed
    {
        return $this->getPropertyValue(AcEnumDDColumnProperty::DefaultValue);
    }

    /**
     * @return string[]
     */
    public function getColumnFormats(): array
    {
        $value = $this->getPropertyValue(AcEnumDDColumnProperty::Format);

        if ($value === null) {
            return [];
        }

        if (is_string($value)) {
            return [$value];
        }

        if (is_array($value)) {
            return array_values(array_filter($value, 'is_string'));
        }

        return [];
    }

    public function getColumnTitle(): string
    {
        $title = $this->getPropertyString(AcEnumDDColumnProperty::ColumnTitle);
        return $title !== '' ? $title : $this->columnName;
    }

    public function getAddColumnStatement(
        string $tableName,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        $definition = $this->getColumnDefinitionForStatement($databaseType);
        if ($definition === '') {
            return '';
        }

        return "ALTER TABLE `$tableName` ADD COLUMN $definition;";
    }

    public function getColumnDefinitionForStatement(
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        $defaultValue = $this->getDefaultValue();
        $size = $this->getSize();

        $isAutoIncrementSet = false;
        $isPrimaryKeySet = false;
        $sqlType = '';

        if ($databaseType === AcEnumSqlDatabaseType::MySql) {
            switch ($this->columnType) {
                case AcEnumDDColumnType::AutoIncrement:
                    $sqlType = 'INT AUTO_INCREMENT PRIMARY KEY';
                    $isAutoIncrementSet = true;
                    $isPrimaryKeySet = true;
                    break;
                case AcEnumDDColumnType::Blob:
                    $sqlType = $this->_blobType($size);
                    break;
                case AcEnumDDColumnType::Date:
                    $sqlType = 'DATE';
                    break;
                case AcEnumDDColumnType::Datetime:
                    $sqlType = 'DATETIME';
                    break;
                case AcEnumDDColumnType::Double:
                    $sqlType = 'DOUBLE';
                    break;
                case AcEnumDDColumnType::Uuid:
                    $sqlType = 'CHAR(36)';
                    break;
                case AcEnumDDColumnType::Integer:
                    $sqlType = $this->_intType($size);
                    break;
                case AcEnumDDColumnType::Json:
                    $sqlType = 'LONGTEXT';
                    break;
                case AcEnumDDColumnType::String:
                    $size = $size > 0 ? $size : 255;
                    $sqlType = "VARCHAR($size)";
                    break;
                case AcEnumDDColumnType::Text:
                    $sqlType = $this->_textType($size);
                    break;
                case AcEnumDDColumnType::Time:
                    $sqlType = 'TIME';
                    break;
                case AcEnumDDColumnType::Timestamp:
                    $sqlType = 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
                    break;
                default:
                    $sqlType = 'TEXT';
            }

            $result = "`{$this->columnName}` $sqlType";

            if ($this->isAutoIncrement() && !$isAutoIncrementSet) {
                $result .= ' AUTO_INCREMENT';
            }
            if ($this->isPrimaryKey() && !$isPrimaryKeySet) {
                $result .= ' PRIMARY KEY';
            }
            if ($this->isUniqueKey()) {
                $result .= ' UNIQUE';
            }
            if ($this->isNotNull()) {
                $result .= ' NOT NULL';
            }

            return $result;
        }

        if ($databaseType === AcEnumSqlDatabaseType::Sqlite) {
            switch ($this->columnType) {
                case AcEnumDDColumnType::AutoIncrement:
                    $sqlType = 'INTEGER PRIMARY KEY AUTOINCREMENT';
                    $isAutoIncrementSet = true;
                    $isPrimaryKeySet = true;
                    break;
                case AcEnumDDColumnType::Double:
                    $sqlType = 'REAL';
                    break;
                case AcEnumDDColumnType::Blob:
                    $sqlType = 'BLOB';
                    break;
                case AcEnumDDColumnType::Integer:
                case AcEnumDDColumnType::YesNo:
                case AcEnumDDColumnType::AutoIndex:
                    $sqlType = 'INTEGER';
                    break;
                default:
                    $sqlType = 'TEXT';
            }

            $result = "`{$this->columnName}` $sqlType";

            if ($this->isAutoIncrement() && !$isAutoIncrementSet) {
                $result .= ' AUTOINCREMENT';
            }
            if ($this->isPrimaryKey() && !$isPrimaryKeySet) {
                $result .= ' PRIMARY KEY';
            }
            if ($this->isUniqueKey()) {
                $result .= ' UNIQUE';
            }
            if ($this->isNotNull()) {
                $result .= ' NOT NULL';
            }

            return $result;
        }

        // Fallback for unknown database type
        return "`{$this->columnName}` TEXT";
    }

    private function _blobType(int $size): string
    {
        if ($size <= 255) return 'TINYBLOB';
        if ($size <= 65535) return 'BLOB';
        if ($size <= 16777215) return 'MEDIUMBLOB';
        return 'LONGBLOB';
    }

    private function _textType(int $size): string
    {
        if ($size <= 255) return 'TINYTEXT';
        if ($size <= 65535) return 'TEXT';
        if ($size <= 16777215) return 'MEDIUMTEXT';
        return 'LONGTEXT';
    }

    private function _intType(int $size): string
    {
        if ($size <= 255) return 'TINYINT';
        if ($size <= 65535) return 'SMALLINT';
        if ($size <= 16777215) return 'MEDIUMINT';
        return 'BIGINT';
    }

    /**
     * @return AcDDRelationship[]
     */
    public function getForeignKeyRelationships(): array
    {
        return AcDDRelationship::getInstances(
            destinationTable: $this->table?->tableName ?? '',
            destinationColumn: $this->columnName
        );
    }

    public function getSize(): int
    {
        return $this->getPropertyInt(AcEnumDDColumnProperty::Size);
    }

    public function isAutoIncrement(): bool
    {
        if ($this->columnType === AcEnumDDColumnType::AutoIncrement) {
            return true;
        }
        return $this->getPropertyBool(AcEnumDDColumnProperty::AutoIncrement);
    }

    public function isAutoNumber(): bool
    {
        return $this->columnType === AcEnumDDColumnType::AutoNumber;
    }

    public function isForeignKey(): bool
    {
        return !empty($this->getForeignKeyRelationships());
    }

    public function isUseForRowLikeFilter(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::UseForRowLikeFilter);
    }

    public function isNotNull(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::NotNull);
    }

    public function isPrimaryKey(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::PrimaryKey);
    }

    public function isRequired(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::Required);
    }

    public function isSelectDistinct(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::IsSelectDistinct);
    }

    public function isSetValuesNullBeforeDelete(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::SetNullBeforeDelete);
    }

    public function isUniqueKey(): bool
    {
        return $this->getPropertyBool(AcEnumDDColumnProperty::UniqueKey);
    }

    /**
     * Populate this column from JSON data.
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

        if (isset($json[self::KEY_COLUMN_TYPE])) {
            if($json[self::KEY_COLUMN_TYPE] instanceof AcEnumDDColumnType){
                $this->columnType = $json[self::KEY_COLUMN_TYPE];
            }
            else{
                $this->columnType = AcEnumDDColumnType::fromValue($json[self::KEY_COLUMN_TYPE]);
            }
            unset($json[self::KEY_COLUMN_TYPE]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData($this, $json);
        return $this;
    }

    /**
     * Convert this column to JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns pretty-printed JSON representation.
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

    private function getPropertyInt(AcEnumDDColumnProperty $property): int
    {
        $prop = $this->columnProperties[$property->value] ?? null;
        return is_numeric($prop?->propertyValue) ? (int)$prop->propertyValue : 0;
    }

    private function getPropertyString(AcEnumDDColumnProperty $property): string
    {
        $prop = $this->columnProperties[$property->value] ?? null;
        return is_string($prop?->propertyValue) ? $prop->propertyValue : '';
    }

    private function getPropertyValue(AcEnumDDColumnProperty $property): mixed
    {
        $prop = $this->columnProperties[$property->value] ?? null;
        return $prop?->propertyValue;
    }
}