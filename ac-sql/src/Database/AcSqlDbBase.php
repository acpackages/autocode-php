<?php

namespace AcSql\Database;

require_once __DIR__.'./../../../autocode/vendor/autoload.php';
require_once __DIR__.'./../../../ac-data-dictionary/vendor/autoload.php';
require_once 'AcSqlDatabase.php';

use AcDataDictionary\Models\AcDataDictionary;
use AcDataDictionary\Models\AcDDTable;
use AcDataDictionary\Models\AcDDTableColumn;
use AcDataDictionary\Models\AcDDTableColumnProperty;
use AcDataDictionary\Models\AcDDTableProperty;
use AcDataDictionary\Models\AcDDTableRowEvent;
use AcSql\Daos\AcBaseSqlDao;
use AcSql\Daos\AcMysqlDao;
use AcSql\Daos\AcSqliteDao;
use Autocode\Enums\AcEnumSqlDatabaseType;
use AcSql\Models\AcSqlConnection;
use Autocode\AcEvents;
use Autocode\AcLogger;
use Autocode\Enums\AcEnumLogType;

class AcSqlDbBase {    
    public AcDataDictionary $acDataDictionary;
    public AcDDTable $acDDTable;
    public ?AcBaseSqlDao $dao;
    public AcEnumSqlDatabaseType $databaseType = AcEnumSqlDatabaseType::Unknown;
    public string $dataDictionaryName = "default";
    public AcEvents $events;
    public AcLogger $logger;    
    public ?AcSqlConnection $sqlConnection;    

    public function __construct(string $dataDictionaryName = "default") {
        $this->databaseType = AcSqlDatabase::$databaseType;
        $this->dataDictionaryName = $dataDictionaryName;
        $this->sqlConnection = AcSqlDatabase::$sqlConnection;        
        $this->acDataDictionary = AcDataDictionary::getInstance(dataDictionaryName:$dataDictionaryName);
        $this->logger = new AcLogger(logType:AcEnumLogType::Print,logMessages:false);
        if($this->databaseType == AcEnumSqlDatabaseType::MySql){
            $this->dao = new AcMysqlDao();
        }
        else if($this->databaseType == AcEnumSqlDatabaseType::Sqlite){
            $this->dao = new AcSqliteDao();
        }
        $this->dao->setSqlConnection($this->sqlConnection);

    }
    
}
