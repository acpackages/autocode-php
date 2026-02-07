<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDColumnType: string {
    case AutoIncrement = 'AUTO_INCREMENT';
    case AutoNumber = 'AUTO_NUMBER';
    case AutoIndex = 'AUTO_INDEX';
    case Blob = 'BLOB';
    case Date = 'DATE';
    case Datetime = 'DATETIME';
    case Double = 'DOUBLE';
    case Encrypted = 'ENCRYPTED';
    case Integer = 'INTEGER';
    case Json = 'JSON';
    case Password = 'PASSWORD';
    case String = 'STRING';
    case Text = 'TEXT';
    case Time = 'TIME';
    case Timestamp = 'TIMESTAMP';
    case Unknown = 'UNKNOWN';
    case Uuid = 'UUID';
    case YesNo = 'YES_NO';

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
