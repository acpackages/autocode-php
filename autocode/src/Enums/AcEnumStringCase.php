<?php

namespace Autocode\Enums;
enum AcEnumStringCase: string {
    case Camel = 'CAMEL';
    case CamelSnake = 'CAMEL_SNAKE';
    case Capital = 'CAPITAL';
    case CapitalSnake = 'CAPITAL_SNAKE';
    case Cobol = 'COBOL';
    case Dot = 'DOT';
    case Kebab = 'KEBAB';
    case Lower = 'LOWER';
    case Pascal = 'PASCAL';
    case PascalSnake = 'PASCAL_SNAKE';
    case ScreamingSnake = 'SCREAMING_SNAKE';
    case Sentence = 'SENTENCE';
    case Snake = 'SNAKE';
    case Train = 'TRAIN';
    case Upper = 'UPPER';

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