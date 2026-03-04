<?php

namespace Autocode\Enums;

enum AcEnumHttpMethod: string {
    case Connect = 'CONNECT';
    case Delete = 'DELETE';
    case Get = 'GET';
    case Head = 'HEAD';
    case Options = 'OPTIONS';
    case Patch = 'PATCH';
    case Post = 'POST';
    case Put = 'PUT';
    case Trace = 'TRACE';
}

?>