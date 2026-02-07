<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDColumnFormat:string 
{
  case Date = "DATE";
  case Encrypt = "ENCRYPT";
  case HideColumn = "HIDE_COLUMN";
  case Json = "JSON";
  case Lowercase = "LOWERCASE";
  case Uppercase = "UPPERCASE";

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