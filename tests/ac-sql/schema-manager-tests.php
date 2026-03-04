Schema Manager<br><br>
<?php 
require_once __DIR__.'./../../autocode/vendor/autoload.php';
require_once __DIR__.'./../../ac-sql/vendor/autoload.php';
require __DIR__.'./../../ac-data-dictionary/vendor/autoload.php';
use AcDataDictionary\Models\AcDataDictionary;
use AcSql\Database\AcSqlDatabase;
use AcSql\Database\AcSqlDbSchemaManager;
use Autocode\Enums\AcEnumSqlDatabaseType;
use AcSql\Models\AcSqlConnection;
$dataDictionaryJson = file_get_contents('../assets/sample_data_dictionary.json');
AcDataDictionary::registerDataDictionaryJsonString($dataDictionaryJson);
AcSqlDatabase::$databaseType = AcEnumSqlDatabaseType::Sqlite;
$acSqlConnection = AcSqlConnection::instanceFromJson(jsonData: [
    AcSqlConnection::KEY_CONNECTION_DATABASE => '../sample_database.db'
]);
AcSqlDatabase::$sqlConnection = $acSqlConnection;
$acSqlDbSchemaManager = new AcSqlDbSchemaManager();
$initResult = $acSqlDbSchemaManager->initDatabase();
print_r($initResult);
echo "<br><br>";
// print_r(AcDataDictionary::$dataDictionaries);
?>