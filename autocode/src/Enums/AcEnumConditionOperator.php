<?php

namespace Autocode\Enums;

enum AcEnumConditionOperator: string {
    case Between = 'BETWEEN';
    case Contains = 'CONTAINS';
    case EndsWith = 'ENDS_WITH';
    case EqualTo = 'EQUAL_TO';
    case GreaterThan = 'GREATER_THAN';
    case GreaterThanEqualTo = 'GREATER_THAN_EQUAL_TO';
    case In = 'IN';
    case IsEmpty = 'IS_EMPTY';
    case IsNotEmpty = 'IS_NOT_EMPTY';
    case IsNotNull = 'IS_NOT_NULL';
    case IsNull = 'IS_NULL';
    case LessThan = 'LESS_THAN';
    case LessThanEqualTo = 'LESS_THAN_EQUAL_TO';
    case NotContains = 'NOT_CONTAINS';
    case NotIn = 'NOT_IN';
    case NotEqualTo = 'NOT_EQUAL_TO';
    case StartsWith = 'STARTS_WITH';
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