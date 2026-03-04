<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDRowOperation: string {
    case Delete = 'DELETE';
    case Format = 'FORMAT';
    case Insert = 'INSERT';
    case Save = 'SAVE';
    case Select = 'SELECT';
    case Update = 'UPDATE';
    case Unknown = 'UNKNOWN';
}

?>
