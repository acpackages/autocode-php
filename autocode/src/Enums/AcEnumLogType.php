<?php

namespace Autocode\Enums;

enum AcEnumLogType: string {
    case Console = 'CONSOLE';
    case Print = 'PRINT';
    case Html = 'HTML';
    case Sqlite = 'SQLITE';
    case Text = 'TEXT';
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