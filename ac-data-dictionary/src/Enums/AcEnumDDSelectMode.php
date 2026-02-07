<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDSelectMode: string {
    case All = 'ALL';
    case Count = 'COUNT';
    case First = 'FIRST';
    case List = 'LIST';
    case ListWithCount = 'LIST_WITH_COUNT';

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