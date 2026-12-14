<?php

namespace Capco\AppBundle\Utils;

// https://github.com/kohana/ohanzee-helpers/blob/master/src/Arr.php
final class Arr
{
    /**
     * @param null $default
     * @param null $delimiter
     *
     * @return mixed
     */
    public static function path(mixed $array, mixed $path, $default = null, $delimiter = null)
    {
        if (!\is_array(value: $array)) {
            // This is not an array!
            return $default;
        }
        if (\is_array(value: $path)) {
            // The path has already been separated into keys
            $keys = $path;
        } else {
            if (isset($array[$path])) {
                // No need to do extra processing
                return $array[$path];
            }
            if (null === $delimiter) {
                // Use the default delimiter
                $delimiter = '.';
            }
            // Remove starting delimiters and spaces
            $path = ltrim(string: (string) $path, characters: "{$delimiter} ");
            // Remove ending delimiters, spaces, and wildcards
            $path = rtrim(string: $path, characters: "{$delimiter} *");
            // Split the keys by delimiter
            $keys = explode(separator: $delimiter, string: $path);
        }
        do {
            $key = array_shift(array: $keys);
            if (ctype_digit(text: (string) $key)) {
                // Make the key an integer
                $key = (int) $key;
            }
            if (isset($array[$key])) {
                if ($keys) {
                    if (\is_array(value: $array[$key])) {
                        // Dig down into the next part of the path
                        $array = $array[$key];
                    } else {
                        // Unable to dig deeper
                        break;
                    }
                } else {
                    // Found the path requested
                    return $array[$key];
                }
            } elseif ('*' === $key) {
                // Handle wildcards
                $values = [];
                foreach ($array as $arr) {
                    if ($value = self::path(array: $arr, path: implode(separator: '.', array: $keys))) {
                        $values[] = $value;
                    }
                }
                if ($values) {
                    // Found the values requested
                    return $values;
                }

                // Unable to dig deeper
                break;
            } else {
                // Unable to dig deeper
                break;
            }
        } while ($keys);

        // Unable to find the value requested
        return $default;
    }
}
