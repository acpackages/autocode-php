<?php

namespace AcSql\Models;

use Autocode\Utils\AcJsonUtils;

class AcSqlSchemaDifference {
    public array $missingTablesInDatabase = [];
    public array $missingTablesInDataDictionary = [];
    public array $modifiedTables = [];

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        
        if (isset($jsonData['modifiedTables'])) {
            $instance->modifiedTables = array_map(function($item) {
                return AcSqlSchemaTableDifference::instanceFromJson($item);
            }, $jsonData['modifiedTables']);
        }
        
        return $instance;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }
}

class AcSqlSchemaTableDifference {
    public string $tableName = "";
    public array $missingColumnsInDatabase = [];
    public array $missingColumnsInDataDictionary = [];

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        return $instance;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }
}
