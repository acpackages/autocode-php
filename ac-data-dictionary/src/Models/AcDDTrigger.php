<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumSqlDatabaseType;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDataDictionary;

/**
 * Represents a database trigger definition from a data dictionary.
 *
 * This class models a database trigger, including its name, the table it's associated with,
 * the event that fires it (e.g., 'AFTER INSERT'), and the SQL code to be executed.
 * It provides methods for generating SQL statements to create or drop the trigger.
 *
 * @example
 * // Retrieve a trigger definition
 * $trigger = AcDDTrigger::getInstance('update_timestamp_on_user_change');
 *
 * // Generate CREATE TRIGGER statement for MySQL
 * $createSql = $trigger->getCreateTriggerStatement(AcEnumSqlDatabaseType::MySql);
 * echo $createSql;
 */
class AcDDTrigger
{
    public const KEY_ROW_OPERATION = 'rowOperation';
    public const KEY_TABLE_NAME = 'tableName';
    public const KEY_TRIGGER_CODE = 'triggerCode';
    public const KEY_TRIGGER_EXECUTION = 'triggerExecution';
    public const KEY_TRIGGER_NAME = 'triggerName';

    /**
     * The DML operation that fires the trigger (e.g., 'INSERT', 'UPDATE', 'DELETE').
     */
    #[AcBindJsonProperty(key: self::KEY_ROW_OPERATION)]
    public string $rowOperation = '';

    /**
     * The timing of the trigger's execution (e.g., 'BEFORE', 'AFTER').
     */
    #[AcBindJsonProperty(key: self::KEY_TRIGGER_EXECUTION)]
    public string $triggerExecution = '';

    /**
     * The name of the table this trigger is attached to.
     */
    #[AcBindJsonProperty(key: self::KEY_TABLE_NAME)]
    public string $tableName = '';

    /**
     * The unique name of the trigger.
     */
    #[AcBindJsonProperty(key: self::KEY_TRIGGER_NAME)]
    public string $triggerName = '';

    /**
     * The SQL code block that is executed when the trigger fires.
     */
    #[AcBindJsonProperty(key: self::KEY_TRIGGER_CODE)]
    public string $triggerCode = '';

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Factory method to create an AcDDTrigger instance from JSON data.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Factory method to retrieve a trigger definition from the data dictionary.
     * Returns an empty instance if not found.
     */
    public static function getInstance(
        string $triggerName,
        string $dataDictionaryName = 'default'
    ): self
    {
        return AcDataDictionary::getTrigger(
            triggerName: $triggerName,
            dataDictionaryName: $dataDictionaryName
        ) ?? new self();
    }

    /**
     * Static helper: Generate DROP TRIGGER statement.
     */
    public static function getDropTriggerStatement(
        string $triggerName,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string
    {
        return "DROP TRIGGER IF EXISTS `$triggerName`;";
    }

    /**
     * Generates a SQL statement to create this trigger.
     * Currently supports MySQL and SQLite syntax (same structure).
     */
    public function getCreateTriggerStatement(
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string
    {
        if (!in_array($databaseType, [AcEnumSqlDatabaseType::MySql, AcEnumSqlDatabaseType::Sqlite], true)) {
            return '';
        }

        // Basic trigger syntax (works for both MySQL and SQLite)
        return "CREATE TRIGGER `$this->triggerName` $this->triggerExecution $this->rowOperation " .
               "ON `$this->tableName` FOR EACH ROW BEGIN $this->triggerCode END;";
    }

    /**
     * Populate this trigger instance from JSON data.
     */
    public function fromJson(array $jsonData): self
    {
        AcJsonUtils::setInstancePropertiesFromJsonData($this, $jsonData);
        return $this;
    }

    /**
     * Convert this trigger to a JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns a pretty-printed JSON representation of the trigger.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}