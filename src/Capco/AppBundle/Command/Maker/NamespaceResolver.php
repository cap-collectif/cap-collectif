<?php

namespace Capco\AppBundle\Command\Maker;

class NamespaceResolver
{
    public static function getFullQualifiedClassName(string $filename): string
    {
        return self::getNamespace(filename: $filename) . '\\' . self::getClassname(filename: $filename);
    }

    private static function getNamespace(string $filename): string
    {
        $lines = file(filename: $filename);
        $array = preg_grep(pattern: '/^namespace /', array: $lines);
        $namespaceLine = array_shift(array: $array);
        $match = [];
        preg_match(pattern: '/^namespace (.*);$/', subject: (string) $namespaceLine, matches: $match);

        return array_pop(array: $match);
    }

    private static function getClassname(string $filename): string
    {
        $directoriesAndFilename = explode(separator: '/', string: $filename);
        $filename = array_pop(array: $directoriesAndFilename);
        $nameAndExtension = explode(separator: '.', string: $filename);

        return array_shift(array: $nameAndExtension);
    }
}
