<?php

namespace ApiDocs\Utils;
require_once __DIR__ ."./../Enums/AcEnumApiDataFormat.php";
require_once __DIR__ ."./../Enums/AcEnumApiDataType.php";
use AcDataDictionary\Enums\AcEnumDDColumnType;
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Models\AcDDTable;
use AcWeb\ApiDocs\Models\AcApiDoc;
use AcWeb\ApiDocs\Models\AcApiDocContent;
use AcWeb\ApiDocs\Models\AcApiDocModel;
use AcWeb\ApiDocs\Models\AcApiDocResponse;
use ApiDocs\Enums\AcEnumApiDataFormat;
use ApiDocs\Enums\AcEnumApiDataType;
use Autocode\Enums\AcEnumHttpResponseCode;
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionNamedType;
use ReflectionProperty;

class AcApiDocUtils
{

    public static function getApiDataFormatFromDataDictionaryDataType(AcEnumDDColumnType $dataType)
    {
        $result = "";        
        if(in_array(needle: $dataType, haystack: [AcEnumDDColumnType::AutoIncrement,AcEnumDDColumnType::Integer])){
            $result =AcEnumApiDataFormat::Int64->value;
        }
        else if($dataType == AcEnumDDColumnType::Double){
            $result =AcEnumApiDataFormat::Double->value;
        }
        else if($dataType == AcEnumDDColumnType::Date){
            $result =AcEnumApiDataFormat::Date->value;
        }
        else if($dataType == AcEnumDDColumnType::Datetime){
            $result =AcEnumApiDataFormat::DateTime->value;
        }
        else if($dataType == AcEnumDDColumnType::Password){
            $result =AcEnumApiDataFormat::Password->value;
        }
        return $result;
    }

    public static function getApiDataTypeFromDataDictionaryDataType(AcEnumDDColumnType $dataType)
    {
        $result = AcEnumApiDataType::String;        
        if(in_array(needle: $dataType, haystack: [AcEnumDDColumnType::AutoIncrement,AcEnumDDColumnType::Integer])){
            $result =AcEnumApiDataType::Integer->value;
        }
        else if(in_array(needle: $dataType, haystack: [AcEnumDDColumnType::Json])){
            $result =AcEnumApiDataType::Object->value;
        }
        else if($dataType == AcEnumDDColumnType::Double){
            $result =AcEnumApiDataType::Number->value;
        }
        return $result;
    }

    public static function getApiModelRefFromAcDDTable(AcDDTable $acDDTable,AcApiDoc &$acApiDoc): array{
        if (isset($acApiDoc->models[$acDDTable->tableName])) {
            return ['$ref' => "#/components/schemas/{$acApiDoc->models[$acDDTable->tableName]->name}"];
        }
        $acApiDocModel = new AcApiDocModel();
        $acApiDocModel->name = $acDDTable->tableName;
        $model = [];
        foreach($acDDTable->tableColumns as $column) {
            $columnType = self::getApiDataTypeFromDataDictionaryDataType($column->columnType);
            $columnFormat = self::getApiDataFormatFromDataDictionaryDataType($column->columnType);
            $model[$column->columnName] = [
                "type" => $columnType
            ];
            if($columnFormat!=""){
                $model[$column->columnName]["format"] = $columnFormat;
            }
        }
        $acApiDocModel->properties = $model;        
        $acApiDoc->addModel($acApiDocModel);
        return ['$ref' => "#/components/schemas/{$acApiDoc->models[$acDDTable->tableName]->name}"];
    }

    public static function getApiModelRefFromClass(string $className, AcApiDoc &$acApiDoc): array
    {
        $refClass = new ReflectionClass(objectOrClass: $className);
        $schemaName = $refClass->getShortName();
        if (isset($acApiDoc->models[$schemaName])) {
            return ['$ref' => "#/components/schemas/{$acApiDoc->models[$schemaName]->name}"];
        }
        $acApiDocModel = new AcApiDocModel();
        $acApiDocModel->name = $schemaName;
        $defaults = $refClass->getDefaultProperties();

        foreach ($refClass->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            $propName = $prop->getName();
            $type = $prop->getType();
            $propSchema = [];
            $allowsNull = false;
            $types = [];
            if ($type instanceof ReflectionUnionType) {
                foreach ($type->getTypes() as $t) {
                    if ($t->getName() === 'null') {
                        $allowsNull = true;
                    } else {
                        $types[] = $t;
                    }
                }
            } elseif ($type instanceof ReflectionNamedType) {
                $allowsNull = $type->allowsNull();
                $types = [$type];
            }
            if (count($types) === 0) {
                $types[] = new ReflectionNamedType('string', true);
                $allowsNull = true;
            }
            $t = $types[0];
            $name = $t->getName();

            if ($t->isBuiltin()) {
                // Map PHP built‑ins to JSON Schema types
                switch ($name) {
                    case 'int':
                    case 'integer':
                        $propSchema['type'] = 'integer';
                        break;
                    case 'float':
                    case 'double':
                        $propSchema['type'] = 'number';
                        break;
                    case 'bool':
                    case 'boolean':
                        $propSchema['type'] = 'boolean';
                        break;
                    case 'array':
                        $propSchema['type'] = 'array';
                        // Without docblocks we can’t infer item types… leave generic
                        $propSchema['items'] = ['type' => 'object'];
                        break;
                    case 'string':
                    default:
                        $propSchema['type'] = 'string';
                        break;
                }
            } else {
                // It’s a class: either an enum or a nested model
                if (is_subclass_of($name, \UnitEnum::class)) {
                    // PHP 8.1+ enum
                    $reflectionEnum = new ReflectionEnum($name);
                    $backingType = $reflectionEnum->getBackingType();
                    if ($backingType) {
                        // backed enum: use underlying type
                        $btName = $backingType->getName();
                        $propSchema['type'] = match ($btName) {
                            'int', 'integer' => 'integer',
                            'string' => 'string',
                            default => 'string',
                        };
                    } else {
                        // pure enum: treat as string
                        $propSchema['type'] = 'string';
                    }
                    // list out all possible enum values
                    $propSchema['enum'] = array_map(
                        fn(ReflectionEnumUnitCase $c) => $c->getBackingValue() ?? $c->getName(),
                        $reflectionEnum->getCases()
                    );
                } else {
                    // Nested object: recurse and add to components
                    $ref = self::getModelSchemaFromClass(className: $name, acApiDoc: $acApiDoc);
                    $propSchema = $ref;
                }
            }
            if ($allowsNull) {
                $propSchema['nullable'] = true;
            }
            if (array_key_exists($propName, $defaults)) {
                $default = $defaults[$propName];
                // Only JSON‑serializable defaults
                if (
                    is_null($default)
                    || is_scalar($default)
                    || (is_array($default) && json_encode($default) !== false)
                ) {
                    $propSchema['default'] = $default;
                }
            }

            $acApiDocModel->properties[$propName] = $propSchema;
        }

        // Register and return a $ref
        $acApiDoc->addModel(model: $acApiDocModel);
        return ['$ref' => "#/components/schemas/{$schemaName}"];
    }

    public static function getApiDocRouteResponsesForOperation(AcEnumDDRowOperation $operation,AcDDTable $acDDTable,AcApiDoc &$acApiDoc): array{
        $schema = AcApiDocUtils::getApiModelRefFromAcDDTable(acDDTable: $acDDTable, acApiDoc: $acApiDoc);
        $responses = [];
        $jsonContent = new AcApiDocContent();
        $jsonContent->encoding = "application/json";
        $contentSchema = [
            "type" => AcEnumApiDataType::Object->value,
            "properties" => [
                "code" => [
                    "type" => AcEnumApiDataType::Integer->value,
                    "enum" => [1,2,3]
                ],
                "status" => [
                    "type" => AcEnumApiDataType::String->value,
                    "enum" => ["success","failure"]
                ],
                "message" => [
                    "type" => AcEnumApiDataType::String->value
                ],
                "rows" => [
                    "type" => AcEnumApiDataType::Array->value,
                    "items" => $schema
                ]
            ]
        ];
        $jsonContent->schema = $contentSchema;
        $acApiDocResponse = new AcApiDocResponse();
        $acApiDocResponse->code = AcEnumHttpResponseCode::Ok;
        $acApiDocResponse->description = "Successfull operation";
        $acApiDocResponse->addContent($jsonContent); 
        $responses[] = $acApiDocResponse;
        return $responses;
    }
    

    

    
}
?>