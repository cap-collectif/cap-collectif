<?php

namespace Capco\AppBundle\GraphQL;

class InfoResolver
{
    /** @return list<string> */
    public function guessHeadersFromFields(array $data): array
    {
        $headers = [];
        $this->appendString(string: '', array: $data, result: $headers);

        return $headers;
    }

    private function appendString(string $string, $array, &$result): void
    {
        if (\is_array(value: $array)) {
            foreach ($array as $key => $value) {
                $newString = \is_int(value: $key) ? $string : ('' !== $string ? $string . '_' : '') . $key;
                $this->appendString(string: $newString, array: $value, result: $result);
            }

            return;
        }
        if (!\in_array(needle: $string, haystack: $result, strict: true)) {
            $result[] = $string;
        }
    }
}
