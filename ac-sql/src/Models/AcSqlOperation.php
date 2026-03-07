<?php

namespace AcSql\Models;

use Autocode\Utils\AcJsonUtils;
use AcDataDictionary\Enums\AcEnumDDRowOperation;

class AcSqlOperation {
    public string $statement = "";
    public array $parameters = [];
    public ?string $operation = AcEnumDDRowOperation::Unknown;
    
    public function __construct(string $statement = "", array $parameters = [], ?string $operation = AcEnumDDRowOperation::Unknown) {
        $this->statement = $statement;
        $this->parameters = $parameters;
        $this->operation = $operation;
    }

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        return $instance;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }
}
