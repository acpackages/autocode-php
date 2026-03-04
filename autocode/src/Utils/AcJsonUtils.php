<?php

namespace Autocode\Utils;

require_once __DIR__ . "/../Annotations/AcBindJsonProperty.php";

use Autocode\Annotations\AcBindJsonProperty;
use ReflectionObject;
use ReflectionProperty;

class AcJsonUtils
{
    /**
     * Converts an object instance to a JSON-compatible array.
     * Skips properties marked with skipInToJson = true.
     */
    public static function getJsonDataFromInstance(object $instance): array
    {
        $result = [];
        $ref = new ReflectionObject($instance);

        foreach ($ref->getProperties() as $property) {
            // Make private/protected properties accessible
            $property->setAccessible(true);

            $propertyName = $property->name;
            $jsonKey = $propertyName;
            $skipInToJson = false;

            $attributes = $property->getAttributes(AcBindJsonProperty::class);
            if (!empty($attributes)) {
                $attrInstance = $attributes[0]->newInstance();
                if ($attrInstance->key !== null) {
                    $jsonKey = $attrInstance->key;
                }
                $skipInToJson = $attrInstance->skipInToJson ?? false;
            }

            // Skip if marked to skip in toJson
            if ($skipInToJson) {
                continue;
            }

            $value = $property->getValue($instance);

            // Only include non-null values (you can change this behavior if needed)
            if ($value !== null) {
                $result[$jsonKey] = self::getJsonForPropertyValue($value);
            }
        }

        return $result;
    }

    /**
     * Recursively converts a value to its JSON representation.
     * Handles objects with toJson() method and arrays.
     */
    public static function getJsonForPropertyValue(mixed $value): mixed
    {
        if (is_object($value)) {
            $ref = new ReflectionObject($value);
            if ($ref->hasMethod('toJson')) {
                return $value->toJson();
            }
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                $result[$key] = self::getJsonForPropertyValue($item);
            }
            return $result;
        }

        return $value;
    }

    /**
     * Legacy / alternative method — calls toJson() if available, otherwise falls back.
     */
    public static function instanceToJson(object $instance): array
    {
        $ref = new ReflectionObject($instance);
        if ($ref->hasMethod('toJson')) {
            return $instance->toJson();
        }

        return self::getJsonDataFromInstance($instance);
    }

    /**
     * Populates an object instance from JSON data.
     * Skips properties marked with skipInFromJson = true.
     */
    public static function setInstancePropertiesFromJsonData(object &$instance, array $jsonData): object
    {
        $ref = new ReflectionObject($instance);

        foreach ($ref->getProperties() as $property) {
            self::setInstancePropertyValueFromJson($instance, $property, $jsonData);
        }

        return $instance;
    }

    /**
     * Sets a single property value from JSON data, respecting skipInFromJson.
     */
    public static function setInstancePropertyValueFromJson(
        object &$instance,
        ReflectionProperty $property,
        array $jsonData
    ): object {
        $property->setAccessible(true);

        $propertyName = $property->name;
        $jsonKey = $propertyName;
        $skipInFromJson = false;
        $arrayType = null;

        $attributes = $property->getAttributes(AcBindJsonProperty::class);
        if (!empty($attributes)) {
            $attrInstance = $attributes[0]->newInstance();
            if ($attrInstance->key !== null) {
                $jsonKey = $attrInstance->key;
            }
            $skipInFromJson = $attrInstance->skipInFromJson ?? false;
            $arrayType = $attrInstance->arrayType ?? null;
        }

        if ($skipInFromJson) {
            return $instance; // Skip this property
        }

        if (!array_key_exists($jsonKey, $jsonData)) {
            return $instance;
        }

        $value = $jsonData[$jsonKey];

        $propertyType = $property->getType();
        if ($propertyType !== null) {
            $typeName = $propertyType->getName();

            // Handle array of objects case
            if ($typeName === 'array' && is_array($value) && $arrayType !== null) {
                $arrayValues = [];
                foreach ($value as $item) {
                    if (is_array($item)) {
                        $obj = new $arrayType();
                        self::setInstancePropertiesFromJsonData($obj, $item);
                        $arrayValues[] = $obj;
                    }
                }
                $value = $arrayValues;
            }
            // Handle single nested object
            elseif (class_exists($typeName) && is_array($value)) {
                $obj = new $typeName();
                self::setInstancePropertiesFromJsonData($obj, $value);
                $value = $obj;
            }
        }

        $property->setValue($instance, $value);
        return $instance;
    }
}