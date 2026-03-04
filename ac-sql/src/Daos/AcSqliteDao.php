<?php

namespace AcSql\Daos;

require_once __DIR__ . './../../../ac-data-dictionary/vendor/autoload.php';
require_once __DIR__ . './../../../autocode/vendor/autoload.php';
require_once __DIR__ . './../Models/AcSqlDaoResult.php';
require_once 'AcBaseSqlDao.php';

use AcDataDictionary\Enums\AcEnumDDColumnProperty;
use AcDataDictionary\Models\AcDDFunction;
use AcDataDictionary\Models\AcDDStoredProcedure;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDDTrigger;
use AcDataDictionary\Models\AcDDView;
use AcDataDictionary\Models\AcDDViewColumn;
use AcExtensions\AcExtensionMethods;
use Autocode\AcEncryption;
use PDO;
use PDOException;
use Autocode\Models\AcResult;
use AcSql\Daos\AcBaseSqlDao;
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Enums\AcEnumDDSelectMode;
use AcDataDictionary\Enums\AcEnumDDColumnFormat;
use AcSql\Models\AcSqlDaoResult;

class AcSqliteDao extends AcBaseSqlDao
{
    private ?PDO $pool = null;

    public function checkDatabaseExist(): AcResult
    {
        $result = new AcResult();
        try {
            // For SQLite, the database is a file. Check if the file exists.
            $exists = file_exists($this->sqlConnection->database);
            $result->setSuccess($exists, message: $exists ? 'Database exists' : 'Database does not exist');
        } catch (\Exception $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function checkTableExist(string $tableName): AcResult
    {
        $result = new AcResult();
        try {
            $db = $this->getConnectionObject();
            if (!$db) {
                $result->setFailure(message: 'Database connection error');
            } else {
                // Query sqlite_master to check for the table's existence.
                $statement = "SELECT name FROM sqlite_master WHERE type='table' AND name = :tableName";
                $stmt = $db->prepare($statement);
                $stmt->execute([':tableName' => $tableName]);
                $exists = $stmt->fetch();
                $result->setSuccess((bool) $exists, message: $exists ? 'Table exists' : 'Table does not exist');
            }
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function createDatabase(): AcResult
    {
        $result = new AcResult();
        try {
            // Connecting to a non-existent SQLite file will create it.
            $db = $this->getConnectionObject();
            if ($db) {
                $result->setSuccess(true, message: 'Database created or already exists');
            } else {
                $result->setFailure(message: 'Failed to create database file.');
            }
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function deleteRows(string $tableName, string $condition = "", array $parameters = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Delete);
        try {
            $statement = "DELETE FROM {$tableName} " . ($condition ? "WHERE {$condition}" : "");
            $db = $this->getConnectionObject();
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParameters: $parameterValues, passedParameters: $parameters);
            $statement = $setParametersResult['statement'];
            $parameterValues = $setParametersResult['statementParameters'];
            $stmt = $db->prepare($statement);
            $stmt->execute($parameterValues);
            $result->affectedRowsCount = $stmt->rowCount();
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function executeMultipleSqlStatements(array $statements, array $parameters = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        $db = $this->getConnectionObject();
        if (!$db) {
            $result->setFailure('Database connection error');
            return $result;
        }

        try {
            $db->beginTransaction();
            foreach ($statements as $statement) {
                // Note: This simple implementation assumes parameters are not needed per statement.
                // For a more complex scenario, the parameters array would need to be structured per statement.
                $stmt = $db->prepare($statement);
                $stmt->execute();
            }
            $db->commit();
            $result->setSuccess();
        } catch (PDOException $e) {
            $db->rollBack();
            $result->setException($e);
        }
        return $result;
    }

    public function executeStatement(string $statement, ?string $operation = AcEnumDDRowOperation::Unknown, ?array $parameters = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: $operation);
        try {
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute($parameters);
            $result->setSuccess();
        } catch (PDOException $e) {
            $result->setException($e);
        }
        return $result;
    }

    public function formatRow(array $row, array $columnFormats = []): array
    {
        foreach ($columnFormats as $key => $formats) {
            if (AcExtensionMethods::arrayContainsKey(key: $key, array: $row)) {
                if (in_array(AcEnumDDColumnFormat::Encrypt, $formats)) {
                    $row[$key] = AcEncryption::decrypt($row[$key]);
                }
                if (in_array(AcEnumDDColumnFormat::Json, $formats)) {
                    if ($row[$key] != null && $row != "") {
                        $row[$key] = json_decode($row[$key]);
                    }
                }
                if (in_array(AcEnumDDColumnFormat::HideColumn, $formats)) {
                    unset($row[$key]);
                }
            }
        }
        return $row;
    }

    public function getConnectionObject(bool $includeDatabase = true): ?PDO
    {
        // For SQLite, the concept of connecting without a database does not apply.
        // The connection is always to the database file.
        if ($this->pool) {
            return $this->pool;
        }

        try {
            // DSN for SQLite. The 'database' property is the file path.
            $dsn = "sqlite:{$this->sqlConnection->database}";
            $this->pool = new PDO($dsn);
            $this->pool->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->pool;
        } catch (PDOException $ex) {
            print_r($ex);
            error_log("Database Connection Error: " . $ex->getMessage());
            return null;
        }
    }

    public function getDatabaseFunctions(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        // SQLite does not have a queryable catalog of user-defined functions like MySQL.
        // They are registered at runtime. We return an empty success result.
        $result->rows = [];
        $result->setSuccess();
        return $result;
    }

    public function getDatabaseStoredProcedures(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        // SQLite does not support stored procedures. Return an empty success result.
        $result->rows = [];
        $result->setSuccess();
        return $result;
    }

    public function getDatabaseTables(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            // Query sqlite_master for tables, excluding internal sqlite tables.
            $statement = "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'";
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDTable::KEY_TABLE_NAME => $row["name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getDatabaseTriggers(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            // Query sqlite_master for triggers.
            $statement = "SELECT name FROM sqlite_master WHERE type = 'trigger'";
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDTrigger::KEY_TRIGGER_NAME => $row["name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getDatabaseViews(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            // Query sqlite_master for views.
            $statement = "SELECT name FROM sqlite_master WHERE type = 'view'";
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDView::KEY_VIEW_NAME => $row["name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getRows(?string $statement, ?string $condition = "", ?array $parameters = [], ?AcEnumDDSelectMode $mode = AcEnumDDSelectMode::List, ?array $columnFormats = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Select);
        try {
            $db = $this->getConnectionObject();
            if ($condition != "") {
                $statement .= " WHERE $condition";
            }

            if ($mode == AcEnumDDSelectMode::Count) {
                // SQLite supports this subquery syntax for counting.
                $statement = "SELECT COUNT(*) AS records_count FROM ($statement) AS records_list";
            }

            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParameters: $parameterValues, passedParameters: $parameters);
            $statement = $setParametersResult['statement'];
            $parameterValues = $setParametersResult['statementParameters'];
            $stmt = $db->prepare($statement);
            $stmt->execute($parameterValues);

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($mode == AcEnumDDSelectMode::List) {
                $result->rows = [];
                foreach ($rows as $row) {
                    $result->rows[] = $this->formatRow(row: $row, columnFormats: $columnFormats);
                }
            } else if ($mode == AcEnumDDSelectMode::Count) {
                if (sizeof($rows) > 0) {
                    $countRow = $rows[0];
                    $result->totalRows = $countRow['records_count'];
                }
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getTableColumns(string $tableName): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Select);
        try {
            $db = $this->getConnectionObject();
            // Use PRAGMA table_info to get column details in SQLite.
            $stmt = $db->prepare("PRAGMA table_info(`{$tableName}`)");
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $properties = [];
                // 'notnull' is 1 if NOT NULL, 0 otherwise.
                if ($row["notnull"]) {
                    $properties[AcEnumDDColumnProperty::NotNull->value] = true; // Set to true if not nullable
                }
                // 'pk' is > 0 if the column is part of the primary key.
                if ($row["pk"] > 0) {
                    $properties[AcEnumDDColumnProperty::PrimaryKey->value] = true;
                }
                // 'dflt_value' contains the default value.
                if ($row["dflt_value"] != null) {
                    $properties[AcEnumDDColumnProperty::DefaultValue->value] = $row["dflt_value"];
                }
                $result->rows[] = [
                    AcDDTableColumn::KEY_COLUMN_NAME => $row["name"],
                    AcDDTableColumn::KEY_COLUMN_TYPE => $row["type"],
                    AcDDTableColumn::KEY_COLUMN_PROPERTIES => $properties
                ];
            }
            $result->setSuccess();
        } catch (PDOException $e) {
            $result->setException($e);
        }
        return $result;
    }

    public function getViewColumns(string $viewName): AcSqlDaoResult
    {
        // For SQLite, getting columns from a view is the same as for a table.
        return $this->getTableColumns($viewName);
    }

    public function insertRow(string $tableName, array $row): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Insert);
        try {
            $columns = [];
            $placeholders = [];
            $parameters = [];

            foreach ($row as $key => $value) {
                $columns[] = $key;
                $placeholder = ":{$key}";
                $placeholders[] = $placeholder;
                $parameters[$placeholder] = $value;
            }

            $statement = "INSERT INTO {$tableName} (" . implode(",", $columns) . ") VALUES (" . implode(",", $placeholders) . ")";
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute($parameters);
            $result->lastInsertedId = $db->lastInsertId();
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function insertRows(string $tableName, array $rows): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Insert);
        $db = $this->getConnectionObject();
        if (!$db) {
            $result->setFailure('Database connection error');
            return $result;
        }

        if (empty($rows)) {
            $result->setSuccess(true, 'No rows to insert.');
            return $result;
        }

        try {
            $db->beginTransaction();

            // Prepare a single statement to be reused.
            $firstRow = $rows[0];
            $columns = array_keys($firstRow);
            $placeholders = array_map(fn ($c) => ":{$c}", $columns);
            $statement = "INSERT INTO {$tableName} (" . implode(",", $columns) . ") VALUES (" . implode(",", $placeholders) . ")";
            $stmt = $db->prepare($statement);

            foreach ($rows as $row) {
                $parameters = [];
                foreach ($columns as $column) {
                    $parameters[":{$column}"] = $row[$column] ?? null;
                }
                $stmt->execute($parameters);
            }

            $db->commit();
            $result->setSuccess();
        } catch (PDOException $ex) {
            $db->rollBack();
            $result->setException($ex);
        }
        return $result;
    }

    public function updateRow(string $tableName, array $row, string $condition = "", array $parameters = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Update);
        try {
            $setValues = [];
            $updateParameters = [];
            foreach ($row as $key => $value) {
                $placeholder = ":set_{$key}";
                $setValues[] = "{$key} = {$placeholder}";
                $updateParameters[$placeholder] = $value;
            }

            // Merge update values with condition parameters
            $allParameters = array_merge($updateParameters, $parameters);

            $setClause = implode(", ", $setValues);
            $statement = "UPDATE {$tableName} SET {$setClause} " . ($condition ? "WHERE {$condition}" : "");

            $db = $this->getConnectionObject();
            $stmt = $db->prepare($statement);
            $stmt->execute($allParameters);
            $result->affectedRowsCount = $stmt->rowCount();
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function updateRows(string $tableName, array $rowsWithConditions): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Update);
        $db = $this->getConnectionObject();
        if (!$db) {
            $result->setFailure('Database connection error');
            return $result;
        }

        try {
            $db->beginTransaction();

            foreach ($rowsWithConditions as $rowWithCondition) {
                if (isset($rowWithCondition['row']) && isset($rowWithCondition['condition'])) {
                    $this->updateRow($tableName, $rowWithCondition['row'], $rowWithCondition['condition'], $rowWithCondition['parameters'] ?? []);
                }
            }

            $db->commit();
            // Note: rowCount for bulk updates in a transaction isn't straightforward.
            // This implementation prioritizes completion over an accurate aggregate affected row count.
            $result->setSuccess();
        } catch (PDOException $ex) {
            $db->rollBack();
            $result->setException($ex);
        }
        return $result;
    }
}