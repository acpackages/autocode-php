<?php

namespace AcExtensions;

trait AcStringExtensions
{
    public static function words(string $string): array
    {
        $string = trim($string);
        $string = preg_replace('/[_\-\.\s]+/', ' ', $string);
        $words = explode(' ', $string);
        $result = [];
        foreach ($words as $word) {
            preg_match_all('/[A-Z]?[a-z]+|[0-9]+|[A-Z]+(?![a-z])/', $word, $matches);
            $result = array_merge($result, $matches[0]);
        }
        return $result;
    }

    public static function charAt(string $string, int $index): string
    {
        return mb_substr($string, $index, 1);
    }

    public static function equalsIgnoreCase(string $string, string $anotherString): bool
    {
        return strtolower($string) === strtolower($anotherString);
    }

    public static function getExtension(string $string): string
    {
        return pathinfo($string, PATHINFO_EXTENSION) ?? '';
    }

    public static function isEmpty(string $string): bool
    {
        return trim($string) === '';
    }

    public static function isAlpha(string $string): bool
    {
        return preg_match('/^[a-zA-Z]+$/', $string) === 1;
    }

    public static function isAlphaNumeric(string $string): bool
    {
        return preg_match('/^[a-zA-Z0-9]+$/', $string) === 1;
    }

    public static function isJson(string $string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    public static function isNotEmpty(string $string): bool
    {
        return !self::isEmpty($string);
    }

    public static function isNumeric(string $string): bool
    {
        return preg_match('/^-?[0-9]+$/', $string) === 1;
    }

    public static function countOccurrencesOf(string $string, string $match): int
    {
        if ($match === '') return 0;
        return substr_count($string, $match);
    }

    public static function parseJsonToArray(string $string): array
    {
        $decoded = json_decode($string, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        return [];
    }

    public static function parseJsonToObject(string $string): object|array
    {
        $decoded = json_decode($string);
        return $decoded ?? new \stdClass();
    }

    public static function random(): string
    {
        return bin2hex(random_bytes(8)) . time();
    }

    public static function regexMatch($pattern, $subject, &$matches = []): bool
    {
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $pattern, $groupMatches);
        $groupNames = $groupMatches[1];
        $escapedPattern = preg_quote($pattern, '#');
        $escapedPattern = str_replace(['\{', '\}'], ['{', '}'], $escapedPattern);
        $convertedPattern = preg_replace('/\{[a-zA-Z_][a-zA-Z0-9_]*\}/', '([^\/]+)', $escapedPattern);
        $regex = '#^' . $convertedPattern . '$#';
        if (!preg_match($regex, $subject, $rawMatches)) {
            $matches = [];
            return false;
        }
        array_shift($rawMatches);
        $namedMatches = [];
        foreach ($groupNames as $index => $name) {
            $namedMatches[$name] = $rawMatches[$index] ?? null;
        }
        $matches = $namedMatches;
        return true;
    }

    public static function toCamelCase(string $string): string
    {
        $words = array_map('strtolower', self::words($string));
        $result = '';
        foreach ($words as $index => $word) {
            if ($index === 0) {
                $result .= $word;
            } else {
                $result .= ucfirst($word);
            }
        }
        return $result;
    }

    public static function toKebabCase(string $string): string
    {
        return implode('-', array_map('strtolower', self::words($string)));
    }

    public static function toSnakeCase(string $string): string
    {
        return implode('_', array_map('strtolower', self::words($string)));
    }

    public static function toPascalCase(string $string): string
    {
        return implode('', array_map('ucfirst', array_map('strtolower', self::words($string))));
    }

    public static function toScreamingSnakeCase(string $string): string
    {
        return implode('_', array_map('strtoupper', self::words($string)));
    }

    public static function toCapitalCase(string $string): string
    {
        return implode(' ', array_map('ucfirst', array_map('strtolower', self::words($string))));
    }

    public static function padWithChar(string $string, string $char, int $toLength): string
    {
        $currentLength = mb_strlen($string);
        if ($currentLength < $toLength) {
            return str_repeat($char, $toLength - $currentLength) . $string;
        }
        return $string;
    }
}

?>