<?php

namespace AcSql\Daos;

require_once __DIR__ . './../../../autocode/vendor/autoload.php';
require_once __DIR__ . './../Models/AcSqlDaoResult.php';
require_once 'AcBaseSqlDao.php';

use Autocode\Models\AcResult;
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Enums\AcEnumDDSelectMode;
use AcDataDictionary\Enums\AcEnumDDColumnFormat;
use AcSql\Models\AcSqlDaoResult;
use AcSql\Models\AcSqlOperation;
use PDO;
use PDOException;
use Exception;

class AcOracleDao extends AcBaseSqlDao {
    private ?PDO $db = null;

    /**
     * Check if the Oracle database schema exists.
     */
    public function checkDatabaseExist(): AcResult {
        $result = new AcResult();
        try {
            $db = $this->getConnectionObject();
            $query = "SELECT username FROM dba_users WHERE username = UPPER(:databaseName)";
            $stmt = $db->prepare($query);
            $stmt->execute(['databaseName' => $this->sqlConnection->username]);
            $rows = $stmt->fetchAll();
            
            if (count($rows) > 0) {
                $result->setSuccess(true, message: 'Database schema exists');
            } else {
                $result->setSuccess(false, message: 'Database schema does not exist');
            }
        } catch (Exception $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    /**
     * Get a connection object to Oracle DB.
     */
    public function getConnectionObject(bool $includeDatabase = true): ?PDO {
        if ($this->db) {
            return $this->db;
        }
        try {
            $dsn = "oci:dbname={$this->sqlConnection->hostname}:{$this->sqlConnection->port}/{$this->sqlConnection->database}";
            $this->db = new PDO($dsn, $this->sqlConnection->username, $this->sqlConnection->password);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $ex) {
            error_log("Database Connection Error: " . $ex->getMessage());
            $this->db = null;
        }
        return $this->db;
    }

    /**
     * Check if a table exists in the Oracle schema.
     */
    public function checkTableExist(string $table): AcResult {
        $result = new AcResult();
        try {
            $db = $this->getConnectionObject();
            $query = "SELECT table_name FROM user_tables WHERE table_name = UPPER(:tableName)";
            $stmt = $db->prepare($query);
            $stmt->execute(['tableName' => $table]);
            $rows = $stmt->fetchAll();
            
            if (count($rows) > 0) {
                $result->setSuccess(true, message: 'Table exists');
            } else {
                $result->setSuccess(false, message: 'Table does not exist');
            }
        } catch (Exception $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    /**
     * Insert rows into a table.
     */
    public function insertRows(string $tableName, array $rows): AcSqlDaoResult {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Insert);
        try {
            $operations = [];
            foreach ($rows as $row) {
                $columns = array_keys($row);
                $placeholders = array_map(fn($col) => ":$col", $columns);
                $statement = "INSERT INTO {$tableName} (" . implode(",", $columns) . ") VALUES (" . implode(",", $placeholders) . ")";
                $operations[] = new AcSqlOperation(statement: $statement, parameters: $row);
            }
            $executionResult = $this->executeSqlOperations($operations);
            if ($executionResult->isSuccess()) {
                $result->setSuccess();
            } else {
                $result->setException($executionResult->exception);
            }
        } catch (Exception $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getRows(?string $statement, ?string $condition = "", ?array $parameters = [], ?AcEnumDDSelectMode $mode = AcEnumDDSelectMode::List, ?array $columnFormats = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult(operation: AcEnumDDRowOperation::Select);
        try {
            $db = $this->getConnectionObject();
            if ($condition != "") {
                $statement .= " WHERE $condition";
            }
            
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($rows as $row) {
                $result->rows[] = $this->formatRow(row: $row, columnFormats: $columnFormats);
            }
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function executeStatement(string $statement, ?string $operation = AcEnumDDRowOperation::Unknown, ?array $parameters = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult(operation: $operation);
        try {
            $db = $this->getConnectionObject();
            $parameterValues = [];
            $setParametersResult = $this->setSqlStatementParameters($statement, statementParametersList: $parameterValues, passedParameters: $parameters, returnMap: false);
            $stmt = $db->prepare($setParametersResult['statement']);
            $stmt->execute($setParametersResult['statementParametersList']);
            $result->setSuccess();
        } catch (PDOException $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function executeMultipleSqlStatements(array $statements, array $parameters = []): AcSqlDaoResult {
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
}
