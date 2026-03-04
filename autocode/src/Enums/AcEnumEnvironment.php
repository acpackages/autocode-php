<?php

namespace Autocode\Enums;

enum AcEnumEnvironment: string {
    case Development = 'DEVELOPMENT';
    case Local = 'LOCAL';
    case Production = 'PRODUCTION';
    case Staging = 'STAGING';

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