<?php

namespace AcSql\Models;

use Autocode\Utils\AcJsonUtils;

class AcSqlConfig {
    public const KEY_CASCADE_DELETE_DESTINATION_ROWS = 'cascadeDeleteDestinationRows';
    public const KEY_CASCADE_DELETE_SOURCE_ROWS = 'cascadeDeleteSourceRows';
    public const KEY_SQLITE_CONF = 'sqliteConfig';

    public bool $cascadeDeleteDestinationRows = false;
    public bool $cascadeDeleteSourceRows = false;
    public ?AcSqliteConfig $sqliteConfig = null;

    public function __construct() {
        $this->sqliteConfig = new AcSqliteConfig();
    }

    public static function instanceFromJson(array $jsonData): self {
        $instance = new self();
        if (isset($jsonData[self::KEY_SQLITE_CONF])) {
            $instance->sqliteConfig = AcSqliteConfig::instanceFromJson($jsonData[self::KEY_SQLITE_CONF]);
            unset($jsonData[self::KEY_SQLITE_CONF]);
        }
        AcJsonUtils::setInstancePropertiesFromJsonData($instance, $jsonData);
        return $instance;
    }

    public function toJson(): array {
        $data = AcJsonUtils::getJsonDataFromInstance($this);
        if ($this->sqliteConfig) {
            $data[self::KEY_SQLITE_CONF] = $this->sqliteConfig->toJson();
        }
        return $data;
    }
}
