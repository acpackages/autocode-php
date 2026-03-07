<?php

namespace Autocode\Utils;

class AcStringUtils {
    public static function toCamelCase(string $string): string {
        $string = str_replace(['-', '_'], ' ', $string);
        $string = ucwords($string);
        $string = str_replace(' ', '', $string);
        return lcfirst($string);
    }

    public static function toPascalCase(string $string): string {
        return ucfirst(self::toCamelCase($string));
    }

    public static function toSnakeCase(string $string): string {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $string));
    }

    public static function toKebabCase(string $string): string {
        return str_replace('_', '-', self::toSnakeCase($string));
    }

    public static function equalsIgnoreCase(string $str1, string $str2): bool {
        return strtolower($str1) === strtolower($str2);
    }
}
