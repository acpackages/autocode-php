<?php

namespace Autocode\Enums;

enum AcEnumLogicalOperator: string {
    case And = 'AND';
    case Or = 'OR';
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