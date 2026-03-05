<?php

namespace AcSql\Database;

require_once __DIR__ . '/../../../ac-data-dictionary/vendor/autoload.php';

use AcDataDictionary\Enums\AcEnumDDColumnType;
use AcDataDictionary\Enums\AcEnumDDColumnProperty;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDTableColumnProperty;

class AcSchemaManagerTables {
    public const SCHEMA_DETAILS = "_ac_schema_details";
    public const SCHEMA_LOGS = "_ac_schema_logs";
}

class TblSchemaDetails {
    public const AC_SCHEMA_DETAIL_ID = "ac_schema_detail_id";
    public const AC_SCHEMA_DETAIL_KEY = "ac_schema_detail_key";
    public const AC_SCHEMA_DETAIL_STRING_VALUE = "ac_schema_detail_string_value";
    public const AC_SCHEMA_DETAIL_NUMERIC_VALUE = "ac_schema_detail_numeric_value";
}

class TblSchemaLogs {
    public const AC_SCHEMA_LOG_ID = "ac_schema_log_id";
    public const AC_SCHEMA_OPERATION = "ac_schema_operation";
    public const AC_SCHEMA_ENTITY_TYPE = "ac_schema_entity_type";
    public const AC_SCHEMA_ENTITY_NAME = "ac_schema_entity_name";
    public const AC_SCHEMA_OPERATION_STATEMENT = "ac_schema_operation_statement";
    public const AC_SCHEMA_OPERATION_RESULT = "ac_schema_operation_result";
    public const AC_SCHEMA_OPERATION_TIMESTAMP = "ac_schema_operation_timestamp";
}

class SchemaDetails {
    public const KEY_CREATED_ON = "CREATED_ON";
    public const KEY_DATA_DICTIONARY_VERSION = "DATA_DICTIONARY_VERSION";
    public const KEY_LAST_UPDATED_ON = "LAST_UPDATED_ON";
}

class AcSMDataDictionary {

    public static $DATA_DICTIONARY_NAME = "_ac_schema";

    public static function getDataDictionary(): array
    {
        return [
            AcDataDictionary::KEY_VERSION => 1,
            AcDataDictionary::KEY_TABLES => [

                AcSchemaManagerTables::SCHEMA_DETAILS => [
                    AcDDTable::KEY_TABLE_NAME => AcSchemaManagerTables::SCHEMA_DETAILS,
                    AcDDTable::KEY_TABLE_COLUMNS => [

                        TblSchemaDetails::AC_SCHEMA_DETAIL_ID => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaDetails::AC_SCHEMA_DETAIL_ID,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::AutoIncrement,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => [
                                AcEnumDDColumnProperty::PrimaryKey->value => [
                                    AcDDTableColumnProperty::KEY_PROPERTY_NAME => AcEnumDDColumnProperty::PrimaryKey->value,
                                    AcDDTableColumnProperty::KEY_PROPERTY_VALUE => true,
                                ]
                            ]
                        ],

                        TblSchemaDetails::AC_SCHEMA_DETAIL_KEY => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaDetails::AC_SCHEMA_DETAIL_KEY,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::String,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => [
                                AcEnumDDColumnProperty::CheckInSave->value => [
                                    AcDDTableColumnProperty::KEY_PROPERTY_NAME => AcEnumDDColumnProperty::CheckInSave->value,
                                    AcDDTableColumnProperty::KEY_PROPERTY_VALUE => true,
                                ]
                            ]
                        ],

                        TblSchemaDetails::AC_SCHEMA_DETAIL_STRING_VALUE => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaDetails::AC_SCHEMA_DETAIL_STRING_VALUE,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Text,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaDetails::AC_SCHEMA_DETAIL_NUMERIC_VALUE => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaDetails::AC_SCHEMA_DETAIL_NUMERIC_VALUE,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Double,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ]
                    ]
                ],

                AcSchemaManagerTables::SCHEMA_LOGS => [
                    AcDDTable::KEY_TABLE_NAME => AcSchemaManagerTables::SCHEMA_LOGS,
                    AcDDTable::KEY_TABLE_COLUMNS => [

                        TblSchemaLogs::AC_SCHEMA_LOG_ID => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_LOG_ID,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::AutoIncrement,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => [
                                AcEnumDDColumnProperty::PrimaryKey->value => [
                                    AcDDTableColumnProperty::KEY_PROPERTY_NAME => AcEnumDDColumnProperty::PrimaryKey->value,
                                    AcDDTableColumnProperty::KEY_PROPERTY_VALUE => true,
                                ]
                            ]
                        ],

                        TblSchemaLogs::AC_SCHEMA_OPERATION => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_OPERATION,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::String,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaLogs::AC_SCHEMA_ENTITY_TYPE => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_ENTITY_TYPE,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Text,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaLogs::AC_SCHEMA_ENTITY_NAME => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_ENTITY_NAME,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Text,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaLogs::AC_SCHEMA_OPERATION_STATEMENT => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_OPERATION_STATEMENT,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Text,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaLogs::AC_SCHEMA_OPERATION_RESULT => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_OPERATION_RESULT,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Text,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ],

                        TblSchemaLogs::AC_SCHEMA_OPERATION_TIMESTAMP => [
                            AcDDTableColumn::KEY_COLUMN_NAME => TblSchemaLogs::AC_SCHEMA_OPERATION_TIMESTAMP,
                            AcDDTableColumn::KEY_COLUMN_TYPE => AcEnumDDColumnType::Timestamp,
                            AcDDTableColumn::KEY_COLUMN_PROPERTIES => []
                        ]
                    ]
                ]
            ]
        ];
    }
}