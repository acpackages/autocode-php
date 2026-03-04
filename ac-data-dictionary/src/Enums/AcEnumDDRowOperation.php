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
