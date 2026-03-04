<?php

namespace Autocode\Enums;

enum AcEnumProgrammingLanguage: string {
    case TypeScript = 'TYPESCRIPT';
    case JavaScript = 'JAVASCRIPT';
    case Dart = 'DART';
    case Php = 'PHP';
    case CSharp = 'CSHARP';
    case Java = 'JAVA';
    case Python = 'PYTHON';
    case Go = 'GO';
    case Kotlin = 'KOTLIN';
    case Swift = 'SWIFT';
    case Ruby = 'RUBY';
    case Rust = 'RUST';
    case C = 'C';
    case CPP = 'CPP';
    case ObjectiveC = 'OBJECTIVEC';
    case Scala = 'SCALA';
    case Perl = 'PERL';
    case Haskell = 'HASKELL';
    case Sql = 'SQL';
    case Shell = 'SHELL';
    case Yaml = 'YAML';
    case Json = 'JSON';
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