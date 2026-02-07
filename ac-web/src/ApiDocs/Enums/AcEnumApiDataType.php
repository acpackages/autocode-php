<?php

namespace ApiDocs\Enums;

enum AcEnumApiDataType: string {
    case Array = 'array';
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Object = 'object';
    case String = 'string';
    case Number = 'number';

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