<?php
require_once __DIR__ . "./../../../ac-web/vendor/autoload.php";
require_once __DIR__ . "./../../../ac-data-dictionary/vendor/autoload.php";
require_once __DIR__ . "./../../../ac-sql/vendor/autoload.php";
require_once __DIR__ . "./Controllers/UserController.php";
use AcDataDictionary\Models\AcDataDictionary;
use AcSql\Database\AcSqlDatabase;
use Autocode\Enums\AcEnumSqlDatabaseType;
use AcSql\Models\AcSqlConnection;
use AcWeb\Core\AcWeb;
use AcWeb\DataDictionary\AcDataDictionaryAutoApi;
$app = new AcWeb();
$app->urlPrefix = "/tests/ac-web/mvc-test";
$app->registerController(UserController::class);
$app->addHostUrl('http://autocode.localhost/tests/ac-web/mvc-test');

/* Data Dictionary Start */

$dataDictionaryJson = file_get_contents(filename: __DIR__ . './../../assets/unifi-data-dictionary.json');
// print_r(($dataDictionaryJson));
AcDataDictionary::registerDataDictionaryJsonString($dataDictionaryJson);
// print_r(AcDataDictionary::$dataDictionaries);
$acDataDictionaryAutoApi = new AcDataDictionaryAutoApi(acWeb: $app);
$acDataDictionaryAutoApi->urlPrefix = '/api';
$acDataDictionaryAutoApi->includeTable('accounts');
// $acDataDictionaryAutoApi->includeTable('apis');
// $acDataDictionaryAutoApi->includeTable('companies');
$acDataDictionaryAutoApi->generate();

/* Data Dictionary End */

/* Database SQL Start */

// AcSqlDatabase::$databaseType = AcEnumSqlDatabaseType::MySql;
// $acSqlConnection = AcSqlConnection::instanceFromJson([
//     "username" => 'root',
//     "password" => '',
//     "hostname" => 'localhost',
//     "port" => 3306,
//     "database" => 'unifi_tradeops',
// ]);
// AcSqlDatabase::$sqlConnection = $acSqlConnection;
AcSqlDatabase::$databaseType = AcEnumSqlDatabaseType::Sqlite;
$acSqlConnection = AcSqlConnection::instanceFromJson(jsonData: [
    AcSqlConnection::KEY_CONNECTION_DATABASE => 'E:/Resources/SampleData/sample_database.db'
]);
AcSqlDatabase::$sqlConnection = $acSqlConnection;

/* Database SQL End */
// print_r($app->routeDefinitions);
$app->serve();
?>