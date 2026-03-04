<?php

namespace Autocode;

use Autocode\Enums\AcEnumEnvironment;

require_once 'AcEnumEnvironment.php';

class AcEnvironment {
    public static AcEnumEnvironment $environment = AcEnumEnvironment::Local;
    public static array $config = [];

    public static function isDevelopment(): bool {
        return self::$environment === AcEnumEnvironment::Development;
    }

    public static function isLocal(): bool {
        return self::$environment === AcEnumEnvironment::Local;
    }

    public static function isProduction(): bool {
        return self::$environment === AcEnumEnvironment::Production;
    }

    public static function isStaging(): bool {
        return self::$environment === AcEnumEnvironment::Staging;
    }
}

?>