<?php

namespace ApiDocs\Enums;

enum AcEnumApiDataFormat: string {
    case Byte = 'byte';
    case Binary = 'binary';
    case Date = 'date';
    case DateTime = 'date-time';
    case Password = 'password';
    case Float = 'float';
    case Double = 'double';
    case Int32 = 'int32';
    case Int64 = 'int64';
}

?>