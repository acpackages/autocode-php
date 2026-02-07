<?php

namespace AcDataDictionary\Models;

use Autocode\Annotations\AcBindJsonProperty;
use Autocode\Enums\AcEnumSqlDatabaseType;
use Autocode\Enums\AcEnumLogicalOperator;
use Autocode\Enums\AcEnumConditionOperator;
use AcDataDictionary\Enums\AcEnumDDColumnType;
use Autocode\Utils\AcJsonUtils;
use Autocode\Utils\AcLogger;
use AcDataDictionary\Models\AcDDCondition;
use AcDataDictionary\Models\AcDDConditionGroup;
use AcDataDictionary\Services\AcDataDictionary;

/**
 * A builder for creating and executing SQL SELECT statements.
 *
 * Provides a fluent interface to build complex SQL queries with dynamic WHERE clauses,
 * nested condition groups, column selection (include/exclude), ordering, and pagination.
 */
class AcDDSelectStatement
{
    public const KEY_CONDITION = 'condition';
    public const KEY_CONDITION_GROUP = 'conditionGroup';
    public const KEY_DATABASE_TYPE = 'databaseType';
    public const KEY_DATA_DICTIONARY_NAME = 'dataDictionaryName';
    public const KEY_EXCLUDE_COLUMNS = 'excludeColumns';
    public const KEY_INCLUDE_COLUMNS = 'includeColumns';
    public const KEY_ORDER_BY = 'orderBy';
    public const KEY_PAGE_NUMBER = 'pageNumber';
    public const KEY_PAGE_SIZE = 'pageSize';
    public const KEY_PARAMETERS = 'parameters';
    public const KEY_SELECT_STATEMENT = 'selectStatement';
    public const KEY_SQL_STATEMENT = 'sqlStatement';
    public const KEY_TABLE_NAME = 'tableName';
    public const KEY_VIEW_NAME = 'viewName';

    // Internal state
    public string $condition = '';
    public AcDDConditionGroup $conditionGroup;
    /** @var AcDDConditionGroup[] */
    public array $groupStack = [];
    /** @var array<string, mixed> */
    public array $parameters = [];
    public string $selectFrom = '';
    public string $selectStatement = '';
    public string $sqlStatement = '';
    private bool $_isDefaultConditionValuesSet = false;
    private string $_condition = '';
    private array $_defaultParameters = [];
    public AcLogger $logger;

    #[AcBindJsonProperty(key: self::KEY_DATABASE_TYPE)]
    public AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown;

    #[AcBindJsonProperty(key: self::KEY_DATA_DICTIONARY_NAME)]
    public string $dataDictionaryName = 'default';

    #[AcBindJsonProperty(key: self::KEY_EXCLUDE_COLUMNS)]
    public array $excludeColumns = [];

    #[AcBindJsonProperty(key: self::KEY_INCLUDE_COLUMNS)]
    public array $includeColumns = [];

    #[AcBindJsonProperty(key: self::KEY_ORDER_BY)]
    public string $orderBy = '';

    #[AcBindJsonProperty(key: self::KEY_PAGE_NUMBER)]
    public int $pageNumber = 0;

    #[AcBindJsonProperty(key: self::KEY_PAGE_SIZE)]
    public int $pageSize = 0;

    #[AcBindJsonProperty(key: self::KEY_TABLE_NAME)]
    public string $tableName = '';

    #[AcBindJsonProperty(key: self::KEY_VIEW_NAME)]
    public string $viewName = '';

    public function __construct(
        string $tableName = '',
        string $viewName = '',
        string $dataDictionaryName = 'default',
        ?AcLogger $logger = null
    ) {
        $this->tableName = $tableName;
        $this->viewName = $viewName;
        $this->dataDictionaryName = $dataDictionaryName;

        $this->logger = $logger ?? new AcLogger(logMessages: false);

        if ($logger !== null) {
            $this->logger->log('Custom logger provided and set');
        }

        $this->conditionGroup = new AcDDConditionGroup();
        $this->conditionGroup->operator = AcEnumLogicalOperator::And;

        $this->groupStack[] = $this->conditionGroup;

        $this->logger->log('Initialized conditionGroup with operator: ' . $this->conditionGroup->operator->value);
        $this->logger->log('Added initial conditionGroup to groupStack. Stack size: ' . count($this->groupStack));
    }

    public static function generateSqlStatement(
        ?string $selectStatement = '',
        ?string $condition = '',
        ?string $orderBy = '',
        int $pageNumber = 0,
        int $pageSize = 0,
        AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown
    ): string {
        $sql = $selectStatement ?? '';

        if ($condition !== null && $condition !== '') {
            $sql .= " WHERE $condition";
        }

        if ($orderBy !== null && $orderBy !== '') {
            $sql .= " ORDER BY $orderBy";
        }

        if ($pageSize > 0 && $pageNumber > 0) {
            $offset = ($pageNumber - 1) * $pageSize;
            $sql .= " LIMIT $offset,$pageSize";
        }

        return $sql;
    }

    public static function instanceFromJson(array $jsonData): self
    {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    public function fromJson(array $jsonData): self
    {
        $this->logger->log('fromJson called with keys: ' . implode(', ', array_keys($jsonData)));
        AcJsonUtils::setInstancePropertiesFromJsonData($this, $jsonData);
        $this->logger->log('Properties set from JSON data');
        return $this;
    }

    public function addCondition(
        string $key,
        AcEnumConditionOperator $operator,
        mixed $value
    ): self {
        $this->logger->log("addCondition called: key=$key, operator={$operator->value}, value=" . var_export($value, true));
        $this->logger->log('Current groupStack size before add: ' . count($this->groupStack));
        $this->groupStack[array_key_last($this->groupStack)]->addCondition($key, $operator, $value);
        $this->logger->log('Condition added to last group in stack');
        return $this;
    }

    public function addConditionGroup(
        array $conditions,
        AcEnumLogicalOperator $operator = AcEnumLogicalOperator::And
    ): self {
        $this->logger->log('addConditionGroup called: conditions count=' . count($conditions) . ', operator=' . $operator->value);
        $this->logger->log('Current groupStack size before add: ' . count($this->groupStack));
        $this->groupStack[array_key_last($this->groupStack)]->addConditionGroup($conditions, $operator);
        $this->logger->log('Condition group added to last group in stack');
        return $this;
    }

    public function endGroup(): self
    {
        $this->logger->log('endGroup called. Current groupStack size: ' . count($this->groupStack));
        if (count($this->groupStack) > 1) {
            $this->logger->log('Popping last group and adding to parent (index ' . (count($this->groupStack) - 2) . ')');
            $lastGroup = array_pop($this->groupStack);
            $this->groupStack[array_key_last($this->groupStack)]->conditions[] = $lastGroup;
            $this->logger->log('Group ended and added to parent. New stack size: ' . count($this->groupStack));
        } else {
            $this->logger->log('endGroup ignored: stack has only 1 group');
        }
        return $this;
    }

    public function startGroup(AcEnumLogicalOperator $operator = AcEnumLogicalOperator::And): self
    {
        $this->logger->log('startGroup called with operator: ' . $operator->value);
        $this->logger->log('Current groupStack size before push: ' . count($this->groupStack));

        $group = new AcDDConditionGroup();
        $group->operator = $operator;
        $this->groupStack[] = $group;

        $this->logger->log('New group pushed to stack with operator: ' . $operator->value . '. New stack size: ' . count($this->groupStack));
        return $this;
    }

    public function getColumns(): array
    {
        $columns = [];

        if (empty($this->includeColumns) && empty($this->excludeColumns)) {
            $this->logger->log('No column filters: selecting all (*)');
            $columns[] = '*';
        } elseif (!empty($this->includeColumns)) {
            $this->logger->log('Including specific columns: ' . implode(', ', $this->includeColumns));
            $columns = $this->includeColumns;
        } elseif (!empty($this->excludeColumns)) {
            if ($this->tableName !== '') {
                $acDDTable = AcDataDictionary::getTable(
                    tableName: $this->tableName,
                    dataDictionaryName: $this->dataDictionaryName
                );
                if ($acDDTable !== null) {
                    $this->logger->log('Excluding columns: ' . implode(', ', $this->excludeColumns) .
                        ' from table with columns: ' . implode(', ', $acDDTable->getColumnNames()));
                    foreach ($acDDTable->getColumnNames() as $columnName) {
                        if (!in_array($columnName, $this->excludeColumns)) {
                            $columns[] = $columnName;
                        }
                    }
                }
            } elseif ($this->viewName !== '') {
                $acDDView = AcDataDictionary::getView(
                    viewName: $this->viewName,
                    dataDictionaryName: $this->dataDictionaryName
                );
                if ($acDDView !== null) {
                    $this->logger->log('Excluding columns: ' . implode(', ', $this->excludeColumns) .
                        ' from view with columns: ' . implode(', ', $acDDView->getColumnNames()));
                    foreach ($acDDView->getColumnNames() as $columnName) {
                        if (!in_array($columnName, $this->excludeColumns)) {
                            $columns[] = $columnName;
                        }
                    }
                }
            }
        }

        return $columns;
    }

    public function getSqlStatement(
        bool $skipCondition = false,
        bool $skipSelectStatement = false,
        bool $skipLimit = false
    ): string {
        $this->logger->log("getSqlStatement called: skipCondition=$skipCondition, skipSelectStatement=$skipSelectStatement, skipLimit=$skipLimit");
        $this->logger->log("Current tableName: $this->tableName, viewName: $this->viewName, includeColumns: " . implode(', ', $this->includeColumns) .
            ", excludeColumns: " . implode(', ', $this->excludeColumns));

        if (!$skipSelectStatement) {
            $this->logger->log('Generating SELECT...FROM clause');
            $columns = $this->getColumns();
            $columnsList = implode(',', $columns);

            if ($this->selectFrom === '') {
                $this->selectFrom = $this->tableName ?: $this->viewName;
            }

            $this->selectStatement = "SELECT $columnsList FROM $this->selectFrom";
            $this->logger->log("SELECT statement generated: $this->selectStatement");
        }

        if (!$skipCondition) {
            $this->logger->log('Generating WHERE clause and parameters');

            if (!$this->_isDefaultConditionValuesSet) {
                $this->_isDefaultConditionValuesSet = true;
                $this->_defaultParameters = $this->parameters;
                $this->_condition = $this->condition;
            }

            $this->condition = $this->_condition;
            $this->parameters = $this->_defaultParameters;
            $this->logger->log('Reset condition and parameters');

            $this->setSqlConditionGroup(
                acDDConditionGroup: $this->conditionGroup,
                includeParenthesis: false
            );
            $this->logger->log("Condition built: $this->condition");
            $this->logger->log('Parameters count: ' . count($this->parameters));
        }

        $this->logger->log("Assembling final SQL with orderBy: $this->orderBy, pageNumber: $this->pageNumber, pageSize: $this->pageSize");
        $this->sqlStatement = self::generateSqlStatement(
            selectStatement: $this->selectStatement,
            condition: $this->condition,
            orderBy: $this->orderBy,
            pageNumber: $skipLimit ? 0 : $this->pageNumber,
            pageSize: $skipLimit ? 0 : $this->pageSize,
            databaseType: $this->databaseType
        );

        $this->logger->log("Final SQL statement: $this->sqlStatement");
        return $this->sqlStatement;
    }

    public function setConditionsFromFilters(array $filters): self
    {
        $this->logger->log('setConditionsFromFilters called with filters keys: ' . implode(', ', array_keys($filters)));

        if (isset($filters[AcFilterGroup::KEY_FILTERS])) {
            $group = AcDDConditionGroup::instanceFromFilterGroup(
                filterGroup: AcFilterGroup::instanceFromJson($filters)
            );
            $filters = $group->toJson();
        }

        if (isset($filters[AcDDConditionGroup::KEY_CONDITIONS])) {
            $operator = AcEnumLogicalOperator::And;
            if (isset($filters[AcDDConditionGroup::KEY_OPERATOR])) {
                $operator = AcEnumLogicalOperator::fromValue($filters[AcDDConditionGroup::KEY_OPERATOR]) ?? AcEnumLogicalOperator::And;
                $this->logger->log("Operator from filters: {$operator->value}");
            }

            $this->logger->log("Adding condition group from filters with operator: {$operator->value}");
            $this->addConditionGroup(
                conditions: $filters[AcDDConditionGroup::KEY_CONDITIONS],
                operator: $operator
            );
        } else {
            $this->logger->log('No conditions key found in filters');
        }

        return $this;
    }

    public function setSqlCondition(AcDDCondition $acDDCondition): self
    {
        $this->logger->log("setSqlCondition called for key: {$acDDCondition->key}, operator: {$acDDCondition->operator->value}, value: " . var_export($acDDCondition->value, true));

        $parameterName = '';
        switch ($acDDCondition->operator) {
            case AcEnumConditionOperator::Between:
                $this->logger->log('Handling BETWEEN operator');
                if (is_array($acDDCondition->value) && count($acDDCondition->value) === 2) {
                    $parameterName = '@parameter' . count($this->parameters);
                    $this->parameters[$parameterName] = $acDDCondition->value[0];
                    $this->condition .= "{$acDDCondition->key} BETWEEN $parameterName";
                    $this->logger->log("Added BETWEEN start param: $parameterName = {$acDDCondition->value[0]}");

                    $parameterName = '@parameter' . count($this->parameters);
                    $this->parameters[$parameterName] = $acDDCondition->value[1];
                    $this->condition .= " AND $parameterName";
                    $this->logger->log("Added BETWEEN end param: $parameterName = {$acDDCondition->value[1]}");
                } else {
                    $this->logger->log('Invalid BETWEEN value: not a list of 2 elements');
                }
                break;

            case AcEnumConditionOperator::Contains:
                $this->logger->log('Handling CONTAINS operator');
                $this->setSqlLikeStringCondition($acDDCondition);
                break;

            case AcEnumConditionOperator::EndsWith:
                $this->logger->log('Handling ENDS_WITH operator');
                $this->setSqlLikeStringCondition(
                    acDDCondition: $acDDCondition,
                    includeInBetween: false,
                    includeStart: false
                );
                break;

            case AcEnumConditionOperator::EqualTo:
                $this->logger->log('Handling EQUAL_TO operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} = $parameterName";
                $this->logger->log("Added EQUAL_TO param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::GreaterThan:
                $this->logger->log('Handling GREATER_THAN operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} > $parameterName";
                $this->logger->log("Added GREATER_THAN param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::GreaterThanEqualTo:
                $this->logger->log('Handling GREATER_THAN_EQUAL_TO operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} >= $parameterName";
                $this->logger->log("Added GREATER_THAN_EQUAL_TO param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::In:
                $this->logger->log('Handling IN operator');
                $parameterName = '@parameter' . count($this->parameters);
                if (is_string($acDDCondition->value)) {
                    $this->parameters[$parameterName] = explode(',', $acDDCondition->value);
                    $this->logger->log('Parsed string value to list for IN');
                } elseif (is_array($acDDCondition->value)) {
                    $this->parameters[$parameterName] = $acDDCondition->value;
                }
                $this->condition .= "{$acDDCondition->key} IN ($parameterName)";
                $this->logger->log("Added IN param: $parameterName = " . var_export($this->parameters[$parameterName], true));
                break;

            case AcEnumConditionOperator::IsEmpty:
                $this->logger->log('Handling IS_EMPTY operator');
                $this->condition .= "{$acDDCondition->key} = ''";
                $this->logger->log('Added IS_EMPTY condition');
                break;

            case AcEnumConditionOperator::IsNotNull:
                $this->logger->log('Handling IS_NOT_NULL operator');
                $this->condition .= "{$acDDCondition->key} IS NOT NULL";
                $this->logger->log('Added IS_NOT_NULL condition');
                break;

            case AcEnumConditionOperator::IsNull:
                $this->logger->log('Handling IS_NULL operator');
                $this->condition .= "{$acDDCondition->key} IS NULL";
                $this->logger->log('Added IS_NULL condition');
                break;

            case AcEnumConditionOperator::LessThan:
                $this->logger->log('Handling LESS_THAN operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} < $parameterName";
                $this->logger->log("Added LESS_THAN param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::LessThanEqualTo:
                $this->logger->log('Handling LESS_THAN_EQUAL_TO operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} <= $parameterName";
                $this->logger->log("Added LESS_THAN_EQUAL_TO param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::NotEqualTo:
                $this->logger->log('Handling NOT_EQUAL_TO operator');
                $parameterName = '@parameter' . count($this->parameters);
                $this->parameters[$parameterName] = $acDDCondition->value;
                $this->condition .= "{$acDDCondition->key} != $parameterName";
                $this->logger->log("Added NOT_EQUAL_TO param: $parameterName = {$acDDCondition->value}");
                break;

            case AcEnumConditionOperator::NotIn:
                $this->logger->log('Handling NOT_IN operator');
                $parameterName = '@parameter' . count($this->parameters);
                if (is_string($acDDCondition->value)) {
                    $this->parameters[$parameterName] = explode(',', $acDDCondition->value);
                    $this->logger->log('Parsed string value to list for NOT_IN');
                } elseif (is_array($acDDCondition->value)) {
                    $this->parameters[$parameterName] = $acDDCondition->value;
                }
                $this->condition .= "{$acDDCondition->key} NOT IN ($parameterName)";
                $this->logger->log("Added NOT_IN param: $parameterName = " . var_export($this->parameters[$parameterName], true));
                break;

            case AcEnumConditionOperator::StartsWith:
                $this->logger->log('Handling STARTS_WITH operator');
                $this->setSqlLikeStringCondition(
                    acDDCondition: $acDDCondition,
                    includeInBetween: false,
                    includeEnd: false
                );
                break;

            default:
                $this->logger->log("Unknown operator: {$acDDCondition->operator->value}, skipping condition");
                break;
        }

        $this->logger->log("setSqlCondition completed. Current condition snippet: " . substr($this->condition, -100));
        return $this;
    }

    public function setSqlConditionGroup(
        AcDDConditionGroup $acDDConditionGroup,
        bool $includeParenthesis = true
    ): self {
        $this->logger->log("setSqlConditionGroup called: operator={$acDDConditionGroup->operator->value}, " .
            "conditions count=" . count($acDDConditionGroup->conditions) . ", includeParenthesis=$includeParenthesis");

        $index = -1;
        foreach ($acDDConditionGroup->conditions as $acDDCondition) {
            $continueOperation = true;

            if ($acDDCondition instanceof AcDDConditionGroup) {
                if (empty($acDDCondition->conditions)) {
                    $continueOperation = false;
                }
            } elseif ($acDDCondition instanceof AcDDCondition) {
                if ($acDDCondition->key === '') {
                    $continueOperation = false;
                }
            }

            if (!$continueOperation) {
                continue;
            }

            $index++;
            $currCon = trim(strtoupper($this->condition));

            if ($currCon !== '' &&
                $currCon !== 'AND' &&
                $currCon !== 'OR' &&
                !str_ends_with($currCon, ' AND') &&
                !str_ends_with($currCon, ' OR')
            ) {
                $this->condition .= " {$acDDConditionGroup->operator->value} ";
                $this->logger->log("Added operator {$acDDConditionGroup->operator->value} before condition $index");
            }

            if ($acDDCondition instanceof AcDDConditionGroup) {
                $this->logger->log("Processing nested group at index $index");
                if ($includeParenthesis) {
                    $this->condition .= '(';
                    $this->logger->log('Added opening parenthesis');
                }

                $this->setSqlConditionGroup($acDDCondition, $includeParenthesis);

                if ($includeParenthesis) {
                    $this->condition .= ')';
                    $this->logger->log('Added closing parenthesis');
                }
            } elseif ($acDDCondition instanceof AcDDCondition) {
                $this->logger->log("Processing condition at index $index");
                $this->setSqlCondition($acDDCondition);
            }
        }

        $this->logger->log("setSqlConditionGroup completed for group with " . count($acDDConditionGroup->conditions) . " conditions");
        return $this;
    }

    public function setSqlLikeStringCondition(
        AcDDCondition $acDDCondition,
        bool $includeEnd = true,
        bool $includeInBetween = true,
        bool $includeStart = true
    ): self {
        $this->logger->log("setSqlLikeStringCondition called: key={$acDDCondition->key}, value=" . var_export($acDDCondition->value, true) .
            ", includeStart=$includeStart, includeInBetween=$includeInBetween, includeEnd=$includeEnd");

        $columnType = AcEnumDDColumnType::Unknown;

        if ($this->tableName !== '') {
            $acDDTableColumn = AcDataDictionary::getTableColumn(
                tableName: $this->tableName,
                columnName: $acDDCondition->key,
                dataDictionaryName: $this->dataDictionaryName
            );
            if ($acDDTableColumn !== null) {
                $columnType = $acDDTableColumn->columnType;
            }
        } elseif ($this->viewName !== '') {
            $acDDViewColumn = AcDataDictionary::getViewColumn(
                viewName: $this->viewName,
                columnName: $acDDCondition->key,
                dataDictionaryName: $this->dataDictionaryName
            );
            if ($acDDViewColumn !== null) {
                $columnType = $acDDViewColumn->columnType;
            }
        }

        $this->logger->log("Retrieved column type: $columnType->value");

        $columnCheck = 'LOWER(' . $acDDCondition->key . ')';
        $likeValue = strtolower($acDDCondition->value);
        $jsonColumn = 'value';
        $conditionParts = [];

        if ($columnType === AcEnumDDColumnType::Json) {
            $this->logger->log('Handling JSON column LIKE conditions');

            if ($includeStart) {
                $parameter1 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter1";
                $this->parameters[$parameter1] = '%"' . $jsonColumn . '":"' . $likeValue . '"%%';
                $this->logger->log("Added JSON START LIKE param: $parameter1");
            }

            if ($includeInBetween) {
                $parameter2 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter2";
                $this->parameters[$parameter2] = '%"' . $jsonColumn . '":"%' . $likeValue . '"%%';
                $this->logger->log("Added JSON IN_BETWEEN LIKE param: $parameter2");
            }

            if ($includeEnd) {
                $parameter3 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter3";
                $this->parameters[$parameter3] = '%"' . $jsonColumn . '":"%' . $likeValue . '"%';
                $this->logger->log("Added JSON END LIKE param: $parameter3");
            }
        } else {
            $this->logger->log('Handling non-JSON column LIKE conditions');

            if ($includeStart) {
                $parameter1 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter1";
                $this->parameters[$parameter1] = $likeValue . '%';
                $this->logger->log("Added START LIKE param: $parameter1");
            }

            if ($includeInBetween) {
                $parameter2 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter2";
                $this->parameters[$parameter2] = '%' . $likeValue . '%';
                $this->logger->log("Added IN_BETWEEN LIKE param: $parameter2");
            }

            if ($includeEnd) {
                $parameter3 = '@parameter' . count($this->parameters);
                $conditionParts[] = "$columnCheck LIKE $parameter3";
                $this->parameters[$parameter3] = $likeValue . '%';
                $this->logger->log("Added END LIKE param: $parameter3");
            }
        }

        if (!empty($conditionParts)) {
            $this->condition .= '(' . implode(' OR ', $conditionParts) . ')';
            $this->logger->log('Added LIKE condition parts: ' . implode(' OR ', $conditionParts));
        } else {
            $this->logger->log('No LIKE condition parts added');
        }

        return $this;
    }

    public function toJson(): array
    {
        $this->logger->log('toJson called');
        $json = AcJsonUtils::getJsonDataFromInstance($this);
        $this->logger->log('JSON serialization completed with keys: ' . implode(', ', array_keys($json)));
        return $json;
    }

    public function __toString(): string
    {
        $this->logger->log('toString called');
        $jsonString = json_encode($this->toJson(), JSON_PRETTY_PRINT);
        $this->logger->log('toString completed');
        return $jsonString;
    }
}