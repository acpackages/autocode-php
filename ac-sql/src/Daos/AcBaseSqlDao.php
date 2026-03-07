<?php

namespace AcSql\Daos;

require_once __DIR__.' ./../../../autocode/vendor/autoload.php';
require_once __DIR__.'./../Models/AcSqlConnection.php';
require_once __DIR__.'./../Models/AcSqlDaoResult.php';

use Autocode\AcLogger;
use Autocode\Models\AcResult;
use Autocode\Enums\AcEnumLogType;
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Enums\AcEnumDDSelectMode;
use AcSql\Models\AcSqlConnection;
use AcSql\Models\AcSqlDaoResult;

use Exception;
use PDO;

class AcBaseSqlDao {
    protected AcLogger $logger;
    protected AcSqlConnection $sqlConnection;

    public function __construct() {
        $this->logger = new AcLogger(logType: AcEnumLogType::Print,logMessages:false);
        $this->sqlConnection = new AcSqlConnection();
    }

    public function checkDatabaseExist(): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function checkFunctionExist(string $functionName): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function checkStoredProcedureExist(string $stroedProcedureName): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function checkTableExist(string $tableName): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function checkTriggerExist(string $triggerName): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function checkViewExist(string $viewName): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function createDatabase(): AcResult {
        $result = new AcResult();
        return $result;
    }

    public function deleteRows(string $tableName, string $condition = "", array $parameters = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function executeMultipleSqlStatements(array $statements, array $parameters = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function executeStatement(string $statement, ?string $operation = AcEnumDDRowOperation::Unknown, ?array $parameters = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function executeSqlOperations(array $operations): AcResult {
        $result = new AcResult();
        $db = $this->getConnectionObject();
        if (!$db) {
            $result->setFailure(message: 'Database connection error');
            return $result;
        }

        try {
            $db->beginTransaction();
            foreach ($operations as $operation) {
                if ($operation instanceof AcSqlOperation) {
                    $parameterValues = [];
                    $setParametersResult = $this->setSqlStatementParameters(
                        $operation->statement,
                        statementParametersList: $parameterValues,
                        passedParameters: $operation->parameters,
                        returnMap: false
                    );
                    $stmt = $db->prepare($setParametersResult['statement']);
                    $stmt->execute($setParametersResult['statementParametersList']);
                }
            }
            $db->commit();
            $result->setSuccess(true, message: 'Operations executed successfully');
        } catch (PDOException $ex) {
            $db->rollBack();
            $result->setException($ex);
        }
        return $result;
    }

    public function formatRow(array $row, array $columnFormats = []): array {
        return $row;
    }

    public function getConnectionObject() {
        try {
            return $this->sqlConnection->getPdo();
        } catch (Exception $ex) {
            $this->logger->log("Error in getConnectionObject: " . $ex->getMessage());
        }
        return null;
    }

    public function getDatabaseFunctions(): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getDatabaseStoredProcedures(): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getDatabaseTables(): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        try {
            // Fetch database tables logic
        } catch (Exception $ex) {
            $result->setException($ex);
        }
        return $result;
    }

    public function getDatabaseTriggers(): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getDatabaseViews(): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getRows(string $statement, ?string $condition = "", ?array $parameters = [],?AcEnumDDSelectMode $mode = AcEnumDDSelectMode::List, ?array $columnFormats = [] ): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getTableColumns(string $tableName): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function getViewColumns(string $viewName): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function insertRow(string $tableName, array $row): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function insertRows(string $tableName, array $rows): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function setSqlConnection(AcSqlConnection $sqlConnection): AcResult {
        $result = new AcResult();
        $this->sqlConnection = $sqlConnection;
        $result->setSuccess();
        return $result;
    }

    public function setSqlConnectionFromJson(array $jsonData): AcResult {
        $result = new AcResult();
        $this->sqlConnection = AcSqlConnection::instanceFromJson($jsonData);
        return $result;
    }

    public function setSqlStatementParameters(string $statement, ?array &$statementParametersList = [], ?array &$statementParametersMap = [], ?array $passedParameters, ?bool $returnMap = true): array {
        if ($returnMap) {
            // Map is already passed as reference
        } else {
            // List is already passed as reference
        }
        $keys = array_keys($passedParameters);
        foreach ($keys as $key) {
            $value = $passedParameters[$key];
            if (!$returnMap) {
                while (strpos($statement, $key) !== false) {
                    $this->logger->log("Searching For Key : $key");
                    $this->logger->log("SQL Statement : $statement");
                    $this->logger->log("Key Value: " . json_encode($value));
                    $beforeQueryString = substr($statement, 0, strpos($statement, $key));
                    $parameterIndex = substr_count($beforeQueryString, '?');
                    
                    if (is_array($value)) {
                        $replacement = implode(',', array_fill(0, count($value), '?'));
                        $statement = preg_replace('/' . preg_quote($key, '/') . '/', $replacement, $statement, 1);
                        array_splice($statementParametersList, $parameterIndex, 0, $value);
                    } else {
                        $statement = preg_replace('/' . preg_quote($key, '/') . '/', '?', $statement, 1);
                        array_splice($statementParametersList, $parameterIndex, 0, [$value]);
                    }
                }
            } else {
                $index = count($statementParametersMap);
                $parameterKey = "parameter$index";
                while (isset($statementParametersMap[$parameterKey])) {
                    $index++;
                    $parameterKey = "parameter$index";
                }

                if (is_array($value)) {
                    $listParamKeys = [];
                    foreach ($value as $i => $val) {
                        $lpKey = "{$parameterKey}_$i";
                        $listParamKeys[] = ":$lpKey";
                        $statementParametersMap[$lpKey] = $val;
                    }
                    $statement = str_replace($key, implode(',', $listParamKeys), $statement);
                } else {
                    $statement = str_replace($key, ":$parameterKey", $statement);
                    $statementParametersMap[$parameterKey] = $value;
                }
            }
        }
        return [
            'statement' => $statement,
            'statementParametersList' => $statementParametersList,
            'statementParametersMap' => $statementParametersMap,
            'passedParameters' => $passedParameters
        ];
    }

    public function updateRow(string $tableName, array $row, string $condition = "", array $parameters = []): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }

    public function updateRows(string $tableName, array $rowsWithConditions): AcSqlDaoResult {
        $result = new AcSqlDaoResult();
        return $result;
    }
}


?>