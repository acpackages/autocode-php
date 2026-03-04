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
}

?>