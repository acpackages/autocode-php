<?php

namespace Autocode\Enums;

enum AcEnumCssUnit: string {
    case Px = 'PX';
    case Cm = 'CM';
    case Mm = 'MM';
    case In = 'IN';
    case Pt = 'PT';
    case Pc = 'PC';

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