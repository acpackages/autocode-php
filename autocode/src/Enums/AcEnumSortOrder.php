<?php

namespace Autocode\Enums;

enum AcEnumSortOrder: string {
    case Ascending = 'ASC';
    case Descending = 'DESC';
    case None = 'NONE';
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