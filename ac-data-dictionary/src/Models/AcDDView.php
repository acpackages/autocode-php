<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumSqlDatabaseType;
use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDViewColumn;

/**
 * Represents a database view definition from a data dictionary.
 *
 * This class models a database view, containing its name, the underlying SELECT query
 * that defines it, and a list of its resulting columns (`AcDDViewColumn`).
 * It provides methods for generating SQL statements to create or drop the view.
 *
 * @example
 * // Retrieve a view definition
 * $userView = AcDDView::getInstance('active_users_view');
 *
 * // Generate the CREATE VIEW statement
 * $createSql = $userView->getCreateViewStatement();
 * echo $createSql;
 */
class AcDDView
{
    public const KEY_VIEW_NAME = 'viewName';
    public const KEY_VIEW_COLUMNS = 'viewColumns';
    public const KEY_VIEW_QUERY = 'viewQuery';

    /**
     * The name of the database view.
     */
    #[AcBindJsonProperty(key: self::KEY_VIEW_NAME)]
    public string $viewName = '';

    /**
     * The complete SELECT statement that defines the view's data.
     */
    #[AcBindJsonProperty(key: self::KEY_VIEW_QUERY)]
    public string $viewQuery = '';

    /**
     * A list of column definitions for the columns exposed by this view.
     *
     * @var AcDDViewColumn[]
     */
    #[AcBindJsonProperty(key: self::KEY_VIEW_COLUMNS)]
    public array $viewColumns = [];

    public function __construct()
    {
        // Empty constructor – properties have defaults
    }

    /**
     * Factory method to create an AcDDView instance from JSON data.
     */
    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    /**
     * Factory method to retrieve a view definition from the data dictionary.
     * Returns an empty instance if not found.
     */
    public static function getInstance(
        string $viewName,
        string $dataDictionaryName = 'default'
    ): self
    {
        return AcDataDictionary::getView(
            viewName: $viewName,
            dataDictionaryName: $dataDictionaryName
        ) ?? new self();
    }

    /**
     * Static helper: Generate DROP VIEW statement.
     */
    public static function getDropViewStatement(
        string $viewName,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string
    {
        return "DROP VIEW IF EXISTS `$viewName`;";
    }

    /**
     * Generates a SQL statement to create this view.
     */
    public function getCreateViewStatement(
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string
    {
        if ($this->viewName === '' || $this->viewQuery === '') {
            return '';
        }

        return "CREATE VIEW `$this->viewName` AS $this->viewQuery;";
    }

    /**
     * Finds a column in this view by its name.
     */
    public function getColumn(string $columnName): ?AcDDViewColumn
    {
        foreach ($this->viewColumns as $column) {
            if ($column->columnName === $columnName) {
                return $column;
            }
        }
        return null;
    }

    /**
     * Gets a list of all column names exposed by this view.
     *
     * @return string[]
     */
    public function getColumnNames(): array
    {
        return array_map(fn($column) => $column->columnName, $this->viewColumns);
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
     * Gets columns marked for use in search queries.
     *
     * @return AcDDViewColumn[]
     */
    public function getSearchQueryColumns(): array
    {
        return array_filter(
            $this->viewColumns,
            fn($column) => $column->isUseForRowLikeFilter()
        );
    }

    /**
     * Populate this view instance from JSON data.
     */
    public function fromJson(array $jsonData): self
    {
        $json = $jsonData;

        // Handle viewColumns (list of column definitions)
        if (isset($json[self::KEY_VIEW_COLUMNS]) && is_array($json[self::KEY_VIEW_COLUMNS])) {
            $this->viewColumns = [];
            foreach ($json[self::KEY_VIEW_COLUMNS] as $columnData) {
                if (is_array($columnData)) {
                    $column = AcDDViewColumn::instanceFromJson($columnData);
                    // Optional: $column->view = $this;  (if AcDDViewColumn has back-reference)
                    $this->viewColumns[] = $column;
                }
            }
            unset($json[self::KEY_VIEW_COLUMNS]);
        }

        AcJsonUtils::setInstancePropertiesFromJsonData($this, $json);
        return $this;
    }

    /**
     * Convert this view to a JSON-compatible array.
     */
    public function toJson(): array
    {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }

    /**
     * Returns a pretty-printed JSON representation of the view.
     */
    public function __toString(): string
    {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }
}