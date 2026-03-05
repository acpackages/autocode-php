Autocode SQL
<br>
<?php 
require '../../ac-data-dictionary/vendor/autoload.php';
use AcDataDictionary\Models\AcDataDictionary;
$dataDictionaryJson = file_get_contents('../assets/samaaj.json');
AcDataDictionary::registerDataDictionaryJsonString($dataDictionaryJson);
$dataDictionary = AcDataDictionary::fromJsonString($dataDictionaryJson);
// print_r($dataDictionary->toJson());
$table = $dataDictionary->getTable('members');
print_r($table->toJson());
?>