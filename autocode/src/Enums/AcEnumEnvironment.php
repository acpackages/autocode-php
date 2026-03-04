<?php

namespace Autocode\Enums;

enum AcEnumEnvironment: string {
    case Development = 'DEVELOPMENT';
    case Local = 'LOCAL';
    case Production = 'PRODUCTION';
    case Staging = 'STAGING';
}

?>