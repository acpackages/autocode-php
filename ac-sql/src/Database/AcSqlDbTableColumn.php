<?php

namespace AcSql\Database;

require_once __DIR__.'./../../../autocode/vendor/autoload.php';
require_once __DIR__.'./../../../ac-data-dictionary/vendor/autoload.php';

use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Enums\AcEnumDDColumnType;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumn;
use Autocode\Enums\AcEnumSqlDatabaseType;

use Autocode\Autocode;
use DateTime;
use Exception;

class AcSqlDbTableColumn extends AcSqlDbBase {
    public string $columnName = "";
    public string $tableName = "";
    public AcDDTable $acDDTable;
    public ?AcDDTableColumn $acDDTableColumn;

    public function __construct(string $tableName,string $columnName, string $dataDictionaryName = "default"){
        parent::__construct(dataDictionaryName: $dataDictionaryName);
        $this->tableName = $tableName;
        $this->columnName = $columnName;
        $this->acDDTable = AcDataDictionary::getTable(tableName: $tableName, dataDictionaryName: $dataDictionaryName);
        $this->acDDTableColumn =  AcDataDictionary::getTableColumn(tableName: $tableName,columnName:$columnName, dataDictionaryName: $dataDictionaryName);
    }

    public static function getDropColumnStatement(string $tableName,string $columnName,?string $databaseType = AcEnumSqlDatabaseType::Unknown): string{
        $result = "ALTER TABLE ".$tableName." DROP COLUMN ".$columnName.";";
        return $result;
    }

    public function getAddColumnStatement():string{
        $result = "";
        if ($this->databaseType == AcEnumSqlDatabaseType::MySql) {
            $result = "ALTER TABLE ".$this->tableName." ADD COLUMN ".$this->getColumnDefinitionForStatement();
        }
        return $result;
    }

    public function getColumnDefinitionForStatement(): string{
        $result = "";
        $columnType = $this->acDDTableColumn->columnType;
        $defaultValue = $this->acDDTableColumn->getDefaultValue();
        $size = $this->acDDTableColumn->getSize();
        $isAutoIncrementSet = false;
        $isPrimaryKeySet = false;
        if ($this->databaseType == AcEnumSqlDatabaseType::MySql) {
            $sqlColumnType = "TEXT";
            switch ($columnType) {
                case AcEnumDDColumnType::AutoIncrement:
                    $sqlColumnType = 'INT AUTO_INCREMENT PRIMARY KEY';
                    $isAutoIncrementSet = true;
                    $isPrimaryKeySet = true;
                    break;
                case AcEnumDDColumnType::Blob:
                    $sqlColumnType = "LONGBLOB";
                    if ($size > 0) {
                        if ($size <= 255) {
                            $sqlColumnType = "TINYBLOB";
                        }
                        if ($size <= 65535) {
                            $sqlColumnType = "BLOB";
                        } else if ($size <= 16777215) {
                            $sqlColumnType = "MEDIUMBLOB";
                        }
                    }
                    break;
                case AcEnumDDColumnType::Date:
                    $sqlColumnType = 'DATE';
                    break;
                case AcEnumDDColumnType::Datetime:
                    $sqlColumnType = 'DATETIME';
                    break;
                case AcEnumDDColumnType::Double:
                    $sqlColumnType = 'DOUBLE';
                    break;
                case AcEnumDDColumnType::Uuid:
                    $sqlColumnType = 'CHAR(36)';
                    break;
                case AcEnumDDColumnType::Integer:
                    $sqlColumnType = 'INT';
                    if ($size > 0) {
                        if ($size <= 255) {
                            $sqlColumnType = "TINYINT";
                        } else if ($size <= 65535) {
                            $sqlColumnType = "SMALLINT";
                        } else if ($size <= 16777215) {
                            $sqlColumnType = "MEDIUMINT";
                        } else if ($size <= 18446744073709551615) {
                            $sqlColumnType = "BIGINT";
                        }
                    }
                    break;
                case AcEnumDDColumnType::Json:
                    $sqlColumnType = 'LONGTEXT';
                    break;
                case AcEnumDDColumnType::String:
                    if ($size == 0) {
                        $size = 255;
                    }
                    $sqlColumnType = "VARCHAR($size)";
                    break;
                case AcEnumDDColumnType::Text:
                    $sqlColumnType = 'LONGTEXT';
                    if ($size > 0) {
                        if ($size <= 255) {
                            $sqlColumnType = "TINYTEXT";
                        }
                        if ($size <= 65535) {
                            $sqlColumnType = "TEXT";
                        } else if ($size <= 16777215) {
                            $sqlColumnType = "MEDIUMTEXT";
                        }
                    }
                    break;
                case AcEnumDDColumnType::Time:
                    $sqlColumnType = 'TIME';
                    break;
                case AcEnumDDColumnType::Timestamp:
                    $sqlColumnType = 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
                    break;
            }
            $result = "$this->columnName $sqlColumnType";
            if ($this->acDDTableColumn->isAutoIncrement() && !$isAutoIncrementSet) {
                $result .= " AUTO_INCREMENT";
            }
            if ($this->acDDTableColumn->isPrimaryKey() && !$isPrimaryKeySet) {
                $result .= " PRIMARY KEY";
            }
            if ($this->acDDTableColumn->isUniqueKey()) {
                $result .= " UNIQUE";
            }
            if ($this->acDDTableColumn->isNotNull()) {
                $result .= " NOT NULL";
            }
            if ($defaultValue != null) {
                // $result.=" DEFAULT $defaultValue";
            }
        } else if ($this->databaseType == AcEnumSqlDatabaseType::Sqlite) {
            $sqlColumnType = "TEXT";
            switch ($columnType) {
                case AcEnumDDColumnType::AutoIncrement:
                    $sqlColumnType = 'INTEGER PRIMARY KEY AUTOINCREMENT';
                    $isAutoIncrementSet = true;
                    $isPrimaryKeySet = true;
                    break;
                case AcEnumDDColumnType::Double:
                    $sqlColumnType = 'REAL';
                    break;
                case AcEnumDDColumnType::Blob:
                    $sqlColumnType = 'BLOB';
                    break;
                case AcEnumDDColumnType::Integer:
                    $sqlColumnType = 'INTEGER';
                    break;
            }
            $result = "$this->columnName $sqlColumnType";
            if ($this->acDDTableColumn->isAutoIncrement() && !$isAutoIncrementSet) {
                $result .= " AUTOINCREMENT";
            }
            if ($this->acDDTableColumn->isPrimaryKey() && !$isPrimaryKeySet) {
                $result .= " PRIMARY KEY";
            }
            if ($this->acDDTableColumn->isUniqueKey()) {
                $result .= " UNIQUE ";
            }
            if ($this->acDDTableColumn->isNotNull()) {
                $result .= " NOT NULL";
            }
            if ($defaultValue != null) {
                // $result.=" DEFAULT $defaultValue";
            }
        }
        return $result;
    }
    
}
