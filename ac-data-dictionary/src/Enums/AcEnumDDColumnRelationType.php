<?php

namespace AcDataDictionary\Enums;
enum AcEnumDDColumnRelationType: string {
    case Any = 'ANY';
    case Source = 'SOURCE';
    case Destination = 'DESTINATION';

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