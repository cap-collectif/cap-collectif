<?php

namespace Capco\AppBundle\Helper;

class ConvertCsvToArray
{
    public function convert(string $filename, string $delimiter = ';')
    {
        if (!file_exists(filename: $filename)) {
            echo "File doesn't exist !";

            return false;
        }

        $header = null;
        $data = [];

        if (false !== ($handle = fopen(filename: $filename, mode: 'r'))) {
            while (false !== ($row = fgetcsv(stream: $handle, length: 0, separator: $delimiter))) {
                if (!$header) {
                    $header = $row;
                } else {
                    $data[] = array_combine(keys: $header, values: $row);
                }
            }
            fclose(stream: $handle);
        }

        return $data;
    }
}
