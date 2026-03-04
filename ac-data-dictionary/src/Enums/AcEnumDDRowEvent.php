<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDRowEvent: string {
    case AfterDelete = 'AFTER_DELETE';
    case AfterFormat = 'AFTER_FORMAT';
    case AfterInsert = 'AFTER_INSERT';
    case AfterModify = 'AFTER_MODIFY';
    case AfterSave = 'AFTER_SAVE';
    case AfterUpdate = 'AFTER_UPDATE';
    case BeforeDelete = 'BEFORE_DELETE';
    case BeforeFormat = 'BEFORE_FORMAT';
    case BeforeInsert = 'BEFORE_INSERT';
    case BeforeModify = 'BEFORE_MODIFY';
    case BeforeSave = 'BEFORE_SAVE';
    case BeforeUpdate = 'BEFORE_UPDATE';
    case Unknown = 'UNKNOWN';
}

?>
