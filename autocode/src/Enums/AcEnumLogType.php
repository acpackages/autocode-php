<?php

namespace Autocode\Enums;

enum AcEnumLogType: string {
    case Console = 'CONSOLE';
    case Print = 'PRINT';
    case Html = 'HTML';
    case Sqlite = 'SQLITE';
    case Text = 'TEXT';
}

?>