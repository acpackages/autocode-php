<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDTableProperty: string {
    case Index = 'INDEX';
    case OrderBy = 'ORDER_BY';
    case PluralName = 'PLURAL_NAME';
    case Remarks = 'REMARKS';
    case SelectSqlQuery = 'SELECT_SQL_QUERY';
    case SqlViewName = 'SQL_VIEW_NAME';
    case SingularName = 'SINGULAR_NAME';
    case Tags = 'TAGS';
}

?>
