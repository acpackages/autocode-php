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