<?php

namespace Autocode\Enums;

enum AcEnumSqlEntity: string {
    case Function = 'FUNCTION';
    case Relationship = 'RELATIONSHIP';
    case StoredProcedure = 'STORED_PROCEDURE';
    case Table = 'TABLE';
    case Trigger = 'TRIGGER';
    case View = 'VIEW';
    case Index = 'INDEX';
    case Schema = 'SCHEMA';
    case Sequence = 'SEQUENCE';
    case Constraint = 'CONSTRAINT';
    case Column = 'COLUMN';
    case Database = 'DATABASE';
    case UserDefinedType = 'USER_DEFINED_TYPE';
    case Synonym = 'SYNONYM';
    case Role = 'ROLE';
    case Rule = 'RULE';
    case DefaultValue = 'DEFAULT';
    case PartitionFunction = 'PARTITION_FUNCTION';
    case PartitionScheme = 'PARTITION_SCHEME';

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