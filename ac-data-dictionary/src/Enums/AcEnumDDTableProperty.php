<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDTableProperty: string {
    case Constraints = 'CONSTRAINTS';
    case Index = 'INDEX';
    case OrderBy = 'ORDER_BY';
    case PluralName = 'PLURAL_NAME';
    case Remarks = 'REMARKS';
    case SelectSqlQuery = 'SELECT_SQL_QUERY';
    case SqlViewName = 'SQL_VIEW_NAME';
    case SingularName = 'SINGULAR_NAME';
    case Tags = 'TAGS';
    case Unknown = 'UNKNOWN';

    public static function fromValue(string $value): ?self
    {
        return self::tryFrom($value);
    }

    public function equals(string $other): bool
    {
        return $this->value === $other;
    }

    public function toJson(): string
    {
        return $this->value;
    }
}

?>
