<?php
namespace AcDataDictionary\Models;

require __DIR__ . './../../../ac-extensions/vendor/autoload.php';
require_once __DIR__ . './../Enums/AcEnumDDColumnRelationType.php';
require_once '_models.php';
use AcExtensions\AcExtensionMethods;
use AcDataDictionary\Enums\AcEnumDDColumnRelationType;
use AcDataDictionary\Models\AcDDFunction;
use AcDataDictionary\Models\AcDDRelationship;
use AcDataDictionary\Models\AcDDStoredProcedure;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDDTrigger;
use AcDataDictionary\Models\AcDDView;
use Autocode\Annotaions\AcBindJsonProperty;
use Autocode\Utils\AcJsonUtils;

class AcDataDictionary {
    public const KEY_DATA_DICTIONARIES = "dataDictionaries";
    public const KEY_FUNCTIONS = "functions";
    public const KEY_RELATIONSHIPS = "relationships";
    public const KEY_STORED_PROCEDURES = "storedProcedures";
    public const KEY_TABLES = "tables";
    public const KEY_TRIGGERS = "triggers";
    public const KEY_VERSION = "version";
    public const KEY_VIEWS = "views";
    
    #[AcBindJsonProperty(key: AcDataDictionary::KEY_DATA_DICTIONARIES)]
    public static array $dataDictionaries = [];

    public array $functions = [];

    public array $relationships = [];

    #[AcBindJsonProperty(key: AcDataDictionary::KEY_STORED_PROCEDURES)]
    public array $storedProcedures = [];

    public array $tables = [];

    public array $triggers = [];

    public int $version = 0;

    public array $views = [];

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        $instance->fromJson($jsonData);
        return $instance;
    }

    public static function fromJsonString(string $jsonString): self {
        $instance = new self();
        $jsonData = AcExtensionMethods::stringParseJsonToArray($jsonString);
        $instance->fromJson($jsonData);
        return $instance;
    }

    public static function getFunctions(string $dataDictionaryName = "default"): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->functions)) {
            foreach ($acDataDictionary->functions as $functionName => $functionData) {
                $result[$functionName] = AcDDFunction::instanceFromJson($functionData);
            }
        }
        return $result;
    }

    public static function getFunction(string $functionName,string $dataDictionaryName = "default"): ?AcDDFunction {
        $result = null;
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->functions)) {
            if(AcExtensionMethods::arrayContainsKey($functionName,$acDataDictionary->functions)){
                $functionData = $acDataDictionary->functions[$functionName];
                $result = AcDDFunction::instanceFromJson($functionData);
            }
        }
        return $result;
    }

    public static function getInstance(string $dataDictionaryName = "default"): self {
        $result = new self();
        if (isset(self::$dataDictionaries[$dataDictionaryName])) {
            $result->fromJson(self::$dataDictionaries[$dataDictionaryName]);
        }
        return $result;
    }

    public static function getRelationships(string $dataDictionaryName = "default"): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->relationships)) {
            foreach ($acDataDictionary->relationships as $relationshipDetails) {
                $result[] = AcDDRelationship::instanceFromJson($relationshipDetails);
            }
        }
        return $result;
    }

    public static function getStoredProcedures(string $dataDictionaryName = "default"): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->storedProcedures)) {
            foreach ($acDataDictionary->storedProcedures as $storedProcedureName => $storedProcedureData) {
                $result[$storedProcedureName] = AcDDStoredProcedure::instanceFromJson($storedProcedureData);
            }
        }
        return $result;
    }

    public static function getStoredProcedure(string $storedProcedureName,string $dataDictionaryName = "default"): ?AcDDStoredProcedure {
        $result = null;
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->storedProcedures)) {
            if(AcExtensionMethods::arrayContainsKey($storedProcedureName,$acDataDictionary->storedProcedures)){
                $storedProcedureData = $acDataDictionary->storedProcedures[$storedProcedureName];
                $result = AcDDStoredProcedure::instanceFromJson($storedProcedureData);
            }
        }
        return $result;
    }

    public static function getTable(string $tableName,string $dataDictionaryName = "default"): ?AcDDTable {
        $result = null;
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->tables)) {
            $tableData = null;
            foreach ($acDataDictionary->tables as $data) {
                if (isset($data[AcDDTable::KEY_TABLE_NAME]) && $data[AcDDTable::KEY_TABLE_NAME] === $tableName) {
                    $tableData = $data;
                    break;
                }
            }
            if ($tableData) {
                $result = AcDDTable::instanceFromJson($tableData);
            }
        }
        return $result;
    }

    public static function getTableColumn(string $tableName,string $columnName,?string $dataDictionaryName = "default"): ?AcDDTableColumn {
        $table = self::getTable($tableName, $dataDictionaryName);
        return $table ? $table->getColumn($columnName) : null;
    }

    public static function getTableColumnRelationships(string $tableName, string $columnName, string $relationType = AcEnumDDColumnRelationType::ANY, string $dataDictionaryName = "default"): array {
        $result = [];
        $allRelationships = self::getRelationships($dataDictionaryName);

        foreach ($allRelationships as $r) {
            $isSource = $r->sourceTable === $tableName && $r->sourceColumn === $columnName;
            $isDestination = $r->destinationTable === $tableName && $r->destinationColumn === $columnName;

            $shouldInclude = false;
            switch ($relationType) {
                case AcEnumDDColumnRelationType::ANY:
                    if ($isSource || $isDestination) $shouldInclude = true;
                    break;
                case AcEnumDDColumnRelationType::SOURCE:
                    if ($isSource) $shouldInclude = true;
                    break;
                case AcEnumDDColumnRelationType::DESTINATION:
                    if ($isDestination) $shouldInclude = true;
                    break;
            }

            if ($shouldInclude) {
                $result[] = $r;
            }
        }
        return $result;
    }

    public static function getTableRelationships(string $tableName, string $relationType = AcEnumDDColumnRelationType::ANY, string $dataDictionaryName = "default"): array {
        $result = [];
        $allRelationships = self::getRelationships($dataDictionaryName);

        foreach ($allRelationships as $r) {
            $isSource = $r->sourceTable === $tableName;
            $isDestination = $r->destinationTable === $tableName;

            $shouldInclude = false;
            switch ($relationType) {
                case AcEnumDDColumnRelationType::ANY:
                    if ($isSource || $isDestination) $shouldInclude = true;
                    break;
                case AcEnumDDColumnRelationType::SOURCE:
                    if ($isSource) $shouldInclude = true;
                    break;
                case AcEnumDDColumnRelationType::DESTINATION:
                    if ($isDestination) $shouldInclude = true;
                    break;
            }

            if ($shouldInclude) {
                $result[] = $r;
            }
        }
        return $result;
    }

    public static function getTables(string $dataDictionaryName = "default", bool $foreignKeysSorted = false): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->tables)) {
            foreach ($acDataDictionary->tables as $tableName => $tableData) {
                $result[$tableName] = AcDDTable::instanceFromJson($tableData);
            }
        }

        if ($foreignKeysSorted) {
            $sortedSuccessfully = true;
            $sortedResult = [];
            while (count($sortedResult) < count($result)) {
                $pendingCount = count($result) - count($sortedResult);
                foreach ($result as $table) {
                    if (!isset($sortedResult[$table->tableName])) {
                        $foundAllRelated = true;
                        $relationships = $table->getForeignKeyRelationships();
                        foreach ($relationships as $relationship) {
                            if (!isset($sortedResult[$relationship->sourceTable]) && $relationship->sourceTable !== $table->tableName) {
                                $foundAllRelated = false;
                                break;
                            }
                        }
                        if ($foundAllRelated) {
                            $sortedResult[$table->tableName] = $table;
                        }
                    }
                }
                if ($pendingCount === (count($result) - count($sortedResult))) {
                    $sortedSuccessfully = false;
                    break;
                }
            }
            if ($sortedSuccessfully) {
                $result = $sortedResult;
            }
        }
        return $result;
    }

    public static function getTriggers(string $dataDictionaryName = "default"): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->triggers)) {
            foreach ($acDataDictionary->triggers as $triggerName => $triggerData) {
                $result[$triggerName] = AcDDTrigger::instanceFromJson($triggerData);
            }
        }
        return $result;
    }

    public static function getTrigger(string $triggerName,string $dataDictionaryName = "default"): ?AcDDTrigger {
        $result = null;
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->triggers)) {
            if(AcExtensionMethods::arrayContainsKey($triggerName,$acDataDictionary->triggers)){
                $triggerData = $acDataDictionary->triggers[$triggerName];
                $result = AcDDTrigger::instanceFromJson($triggerData);
            }
        }
        return $result;
    }

    public static function getViews(string $dataDictionaryName = "default"): array {
        $result = [];
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->views)) {
            foreach ($acDataDictionary->views as $viewName => $viewData) {
                $result[$viewName] = AcDDView::instanceFromJson($viewData);
            }
        }
        return $result;
    }

    public static function getView(string $viewName,string $dataDictionaryName = "default"): ?AcDDView {
        $result = null;
        $acDataDictionary = self::getInstance($dataDictionaryName);
        if (!empty($acDataDictionary->views)) {
            if(AcExtensionMethods::arrayContainsKey($viewName,$acDataDictionary->views)){
                $viewData = $acDataDictionary->views[$viewName];
                $result = AcDDView::instanceFromJson($viewData);
            }
        }
        return $result;
    }

    public static function getViewColumn(string $viewName, string $columnName, string $dataDictionaryName = "default"): ?AcDDViewColumn {
        $view = self::getView($viewName, $dataDictionaryName);
        return $view ? $view->getColumn($columnName) : null;
    }

    public static function registerDataDictionary(array $dataDictionaryJson, string $dataDictionaryName = "default"): void {
        self::$dataDictionaries[$dataDictionaryName] = $dataDictionaryJson;
    }

    public static function registerDataDictionaryJsonString(string $jsonString, string $dataDictionaryName = "default"): void {
        $jsonData = AcExtensionMethods::stringParseJsonToArray($jsonString);
        self::registerDataDictionary($jsonData,$dataDictionaryName);
    }

    public function fromJson(array $jsonData): static {
        AcJsonUtils::setInstancePropertiesFromJsonData(instance: $this, jsonData: $jsonData);
        return $this;
    }

    public function getTableNames(): array {
        return array_keys($this->tables);
    }

    public function getTablesList(): array {
        return array_values($this->tables);
    }

    public function getTableColumnNames(string $tableName): array {
        return isset($this->tables[$tableName][AcDDTable::KEY_TABLE_COLUMNS])
            ? array_keys($this->tables[$tableName][AcDDTable::KEY_TABLE_COLUMNS])
            : [];
    }

    public function getTableColumnsList(string $tableName): array {
        return isset($this->tables[$tableName][AcDDTable::KEY_TABLE_COLUMNS])
            ? array_values($this->tables[$tableName][AcDDTable::KEY_TABLE_COLUMNS])
            : [];
    }

    public function getTableRelationshipsList(string $tableName, bool $asDestination = true): array {
        $result = [];
        foreach ($this->relationships as $relationshipDetails) {
            $checkColumn = $asDestination ? AcDDRelationship::KEY_DESTINATION_TABLE : AcDDRelationship::KEY_SOURCE_TABLE;
            if (isset($relationshipDetails[$checkColumn]) && $relationshipDetails[$checkColumn] === $tableName) {
                $result[] = $relationshipDetails;
            }
        }
        return $result;
    }

    public function getTableTriggersList(string $tableName): array {
        return array_filter(array_values($this->triggers), function ($triggerDetails) use ($tableName) {
            return isset($triggerDetails[AcDDTrigger::KEY_TABLE_NAME]) && $triggerDetails[AcDDTrigger::KEY_TABLE_NAME] === $tableName;
        });
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance(instance: $this);
    }

    public function __toString(): string {
        return json_encode($this->toJson(), JSON_PRETTY_PRINT);
    }

}

?>