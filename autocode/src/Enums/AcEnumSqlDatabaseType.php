<?php

namespace Autocode\Enums;

enum AcEnumSqlDatabaseType: string {
    case MariaDB = 'MARIADB';
    case MsSql = 'MSSQL';
    case MySql = 'MYSQL';
    case Oracle = 'ORACLE';
    case PostgreSql = 'POSTGRE_SQL';
    case Sqlite = 'SQLITE';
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

?>