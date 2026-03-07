<?php

namespace AcSql\Models;

use Autocode\Utils\AcJsonUtils;

class AcSqlStatement {
    public string $statement = "";
    public array $parameters = [];

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        return $instance;
    }

    public function toJson(): array {
        return AcJsonUtils::getJsonDataFromInstance($this);
    }
}
