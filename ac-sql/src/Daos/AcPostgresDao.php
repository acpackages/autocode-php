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
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Enums\AcEnumDDSelectMode;
use AcDataDictionary\Enums\AcEnumDDColumnFormat;
use AcSql\Models\AcSqlDaoResult;
use AcSql\Models\AcSqlOperation;

class AcPostgresDao extends AcBaseSqlDao
{
    private ?PDO $pool = null;

    public function checkDatabaseExist(): AcResult
    {
        $result = new AcResult();
        try {
            $statement = "SELECT 1 FROM pg_database WHERE datname = @databaseName";
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: ["@databaseName" => $this->sqlConnection->database], returnMap: false);
            $db = $this->getConnectionObject(false);
            if (!$db) {
                $result->setFailure(message: 'Database connection error');
            } else {
                $stmt = $db->prepare($setParametersResult['statement']);
                $stmt->execute($setParametersResult['statementParametersList']);
                $exists = $stmt->fetch();
                $result->setSuccess((bool) $exists, message: $exists ? 'Database exists' : 'Database does not exist');
            }
        } catch (PDOException $ex) {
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
                $statement = "SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname != 'pg_catalog' AND schemaname != 'information_schema' AND tablename = @tableName";
                $parameterValues = [];
                $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: ['@tableName' => $tableName], returnMap: false);
                $stmt = $db->prepare($setParametersResult['statement']);
                $stmt->execute($setParametersResult['statementParametersList']);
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
            $db = $this->getConnectionObject(false);
            $statement = "CREATE DATABASE \"{$this->sqlConnection->database}\"";
            $db->exec($statement);
            $result->setSuccess(true, message: 'Database created');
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
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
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
        $operations = [];
        foreach ($statements as $statement) {
            $operations[] = new AcSqlOperation(statement: $statement, parameters: $parameters);
        }
        $executionResult = $this->executeSqlOperations($operations);
        if ($executionResult->isSuccess()) {
            $result->setSuccess();
        } else {
            $result->setException($executionResult->exception);
        }
        return $result;
    }

    public function executeStatement(string $statement, ?string $operation = AcEnumDDRowOperation::Unknown, ?array $parameters = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: $operation);
        try {
            $db = $this->getConnectionObject();
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
            $result->affectedRowsCount = $stmt->rowCount();
            $result->setSuccess();
        } catch (PDOException $e) {
            $result->setException($e);
        }
        return $result;
    }

    public function getConnectionObject(bool $includeDatabase = true): ?PDO
    {
        try {
            if (!$this->pool || !$includeDatabase) {
                if ($includeDatabase) {
                    $dsn = "pgsql:host={$this->sqlConnection->hostname};dbname={$this->sqlConnection->database};port={$this->sqlConnection->port}";
                    $this->pool = new PDO($dsn, $this->sqlConnection->username, $this->sqlConnection->password);
                    $this->pool->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    return $this->pool;
                } else {
                    $dsn = "pgsql:host={$this->sqlConnection->hostname};port={$this->sqlConnection->port};dbname=postgres";
                    $pool = new PDO($dsn, $this->sqlConnection->username, $this->sqlConnection->password);
                    $pool->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    return $pool;
                }
            } else {
                return $this->pool;
            }
        } catch (PDOException $ex) {
            error_log("Database Connection Error: " . $ex->getMessage());
        }
        return null;
    }

    public function getDatabaseFunctions(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            $statement = "SELECT routine_name FROM information_schema.routines WHERE routine_schema = 'public' AND routine_type = 'FUNCTION'";
            $db = $this->getConnectionObject();
            $stmt = $db->query($statement);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDFunction::KEY_FUNCTION_NAME => $row["routine_name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getDatabaseStoredProcedures(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            $statement = "SELECT routine_name FROM information_schema.routines WHERE routine_schema = 'public' AND routine_type = 'PROCEDURE'";
            $db = $this->getConnectionObject();
            $stmt = $db->query($statement);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDStoredProcedure::KEY_STORED_PROCEDURE_NAME => $row["routine_name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getDatabaseTables(): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult();
        try {
            $statement = "SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'";
            $db = $this->getConnectionObject();
            $stmt = $db->query($statement);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDTable::KEY_TABLE_NAME => $row["tablename"]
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
            $statement = "SELECT trigger_name FROM information_schema.triggers WHERE event_object_schema = 'public'";
            $db = $this->getConnectionObject();
            $stmt = $db->query($statement);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDTrigger::KEY_TRIGGER_NAME => $row["trigger_name"]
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
            $statement = "SELECT table_name FROM information_schema.views WHERE table_schema = 'public'";
            $db = $this->getConnectionObject();
            $stmt = $db->query($statement);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $result->rows[] = [
                    AcDDView::KEY_VIEW_NAME => $row["table_name"]
                ];
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getRows(?string $statement, ?string $condition = "", ?array $parameters = [], ?AcEnumDDSelectMode $mode = AcEnumDDSelectMode::List , ?array $columnFormats = []): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Select);
        try {
            $db = $this->getConnectionObject();
            if ($condition != "") {
                $statement .= " WHERE $condition";
            }
            if ($mode == AcEnumDDSelectMode::Count) {
                $statement = "SELECT COUNT(*) AS records_count FROM ($statement) AS records_list";
            }
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($mode == AcEnumDDSelectMode::List) {                
                foreach ($rows as $row) {
                    $result->rows[] = $this->formatRow(row: $row, columnFormats: $columnFormats);
                }
            } else if ($mode == AcEnumDDSelectMode::Count) { 
                if(sizeof($rows)>0){
                    $result->totalRows = $rows[0]['records_count'];
                }
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function insertRow(string $tableName, array $row): AcSqlDaoResult
    {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Insert);
        try {
            $columns = array_keys($row);
            $placeholders = array_map(fn($col) => "@$col", $columns);
            $parameters = [];
            foreach ($row as $key => $value) {
                $parameters["@$key"] = $value;
            }
            $statement = "INSERT INTO {$tableName} (" . implode(",", $columns) . ") VALUES (" . implode(",", $placeholders) . ")";
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $db = $this->getConnectionObject();
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
            $result->lastInsertedId = $db->lastInsertId();
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }
}
