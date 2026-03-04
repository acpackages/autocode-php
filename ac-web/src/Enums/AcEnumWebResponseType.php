<?php

namespace AcWeb\Enums;

enum AcEnumWebResponseType: string {
    case Download = 'DOWNLOAD';
    case File = 'FILE';
    case Html = 'HTML';
    case Json = 'JSON';
    case Redirect = 'REDIRECT';
    case Raw = 'RAW';
    case Text = 'TEXT';
    case View = 'VIEW';
}

?>