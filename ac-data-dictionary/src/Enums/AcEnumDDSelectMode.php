<?php

namespace AcDataDictionary\Enums;

enum AcEnumDDSelectMode: string {
    case All = 'ALL';
    case Count = 'COUNT';
    case First = 'FIRST';
    case List = 'LIST';
    case ListWithCount = 'LIST_WITH_COUNT';
}

?>