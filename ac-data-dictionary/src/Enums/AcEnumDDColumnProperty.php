<?php

namespace AcDataDictionary\Enums;
enum AcEnumDDColumnProperty: string
{
    case AutoIncrement = "AUTO_INCREMENT";
    case AutoNumberLength = "AUTO_NUMBER_LENGTH";
    case AutoNumberPrefix = "AUTO_NUMBER_PREFIX";
    case CheckInAutoNumber = "CHECK_IN_AUTO_NUMBER";
    case CheckInModify = "CHECK_IN_MODIFY";
    case CheckInSave = "CHECK_IN_SAVE";
    case ColumnTitle = "COLUMN_TITLE";
    case DefaultValue = "DEFAULT_VALUE";
    case ForeignKey = "FOREIGN_KEY";
    case Format = "FORMAT";
    case IsSelectDistinct = "IS_SELECT_DISTINCT";
    case NotNull = "NOT_NULL";
    case Remarks = "REMARKS";
    case Required = "REQUIRED";
    case PrimaryKey = "PRIMARY_KEY";
    case ValueOptions = "VALUE_OPTIONS";
    case SetNullBeforeDelete = "SET_NULL_BEFORE_DELETE";
    case Size = "SIZE";
    case Tags = "TAGS";
    case UniqueKey = "UNIQUE_KEY";
    case UseForRowLikeFilter = "USE_FOR_ROW_LIKE_FILTER";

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
