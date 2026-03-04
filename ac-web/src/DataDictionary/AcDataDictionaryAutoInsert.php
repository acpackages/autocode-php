<?php
namespace AcWeb\DataDictionary;
use AcDataDictionary\Enums\AcEnumDDRowOperation;
use AcDataDictionary\Models\AcDDTable;
use AcSql\Database\AcSqlDbTable;
use AcWeb\ApiDocs\Models\AcApiDocContent;
use AcWeb\ApiDocs\Models\AcApiDocRequestBody;
use AcWeb\ApiDocs\Models\AcApiDocRoute;
use AcWeb\Models\AcWebRequest;
use AcWeb\Models\AcWebResponse;
use ApiDocs\Enums\AcEnumApiDataType;
use ApiDocs\Utils\AcApiDocUtils;
use Autocode\Models\AcResult;
class AcDataDictionaryAutoInsert
{

    public function __construct(public AcDDTable $acDDTable, public AcDataDictionaryAutoApi &$acDataDictionaryAutoApi)
    {
        $apiUrl = $acDataDictionaryAutoApi->urlPrefix . '/' . $acDDTable->tableName . "/" . $acDataDictionaryAutoApi->pathForInsert;
        $acDataDictionaryAutoApi->acWeb->post(url: $apiUrl, handler: $this->getHandler(), acApiDocRoute: $this->getAcApiDocRoute());
    }

    private function getAcApiDocRoute(): AcApiDocRoute
    {
        $acApiDocRoute = new AcApiDocRoute();
        $acApiDocRoute->addTag($this->acDDTable->tableName);
        $acApiDocRoute->summary = "Insert " . $this->acDDTable->tableName;
        $acApiDocRoute->description = "Auto generated data dictionary api to insert row in table " . $this->acDDTable->tableName.". Either single row or multiple rows can be added at a time.";
        $schema = AcApiDocUtils::getApiModelRefFromAcDDTable(acDDTable: $this->acDDTable, acApiDoc: $this->acDataDictionaryAutoApi->acWeb->acApiDoc);
        $content = new AcApiDocContent();
        $content->encoding = "application/json";
        $contentSchema = [
            "type" => AcEnumApiDataType::Object->value,
            "properties" => [
                "row" => $schema,
                "rows" => [
                    "type" => AcEnumApiDataType::Array->value,
                    "items" => $schema
                ]
            ]
        ];
        $content->schema = $contentSchema;
        $requestBody = new AcApiDocRequestBody();
        $requestBody->addContent(content: $content);
        $acApiDocRoute->requestBody = $requestBody;
        $responses = AcApiDocUtils::getApiDocRouteResponsesForOperation(operation:AcEnumDDRowOperation::Insert, acDDTable:$this->acDDTable,acApiDoc:$this->acDataDictionaryAutoApi->acWeb->acApiDoc);
        foreach ($responses as $response) {
            $acApiDocRoute->addResponse(acApiDocResponse: $response);
        }    
        return $acApiDocRoute;
    }

    private function getHandler(): callable
    {
        $handler = function (AcWebRequest $acWebRequest): AcWebResponse {
            $acSqlDbTable = new AcSqlDbTable(tableName: $this->acDDTable->tableName);
            $response = new AcResult();
            if(isset($acWebRequest->body['row'])){
                $response = $acSqlDbTable->insertRow(row: $acWebRequest->body['row']);
            }
            else if(isset($acWebRequest->body['rows'])){
                $response = $acSqlDbTable->insertRows(rows: $acWebRequest->body['rows']);
            }
            else{
                $response->message = "parameters missing";
            }
            return AcWebResponse::json(data: $response);
        };
        return $handler;
    }
}

?>