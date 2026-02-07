<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDTableConstraint: string
{
    case CompositPrimaryKey = 'COMPOSITE_PRIMARY_KEY';
    case CompositeUniqueKey  = 'COMPOSITE_UNIQUE_KEY';

    /**
     * Unknown property.
     */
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