<?php

namespace Capco\AppBundle\Utils;

use GuzzleHttp\Client;

class Map
{
    public function __construct(
        private readonly string $apiServerKey
    ) {}

    public function getFormattedAddress(string $address)
    {
        $this->checkApiKey();
        $updatedAddress = null;

        $endpoint = "https://maps.googleapis.com/maps/api/geocode/json?address={$address}&key={$this->apiServerKey}";

        $client = new Client();
        $res = $client->request(method: 'GET', uri: $endpoint);

        $content = json_decode(json: $res->getBody()->getContents(), associative: true);

        if ('OK' === $content['status']) {
            $updatedAddress = json_encode(value: [$content['results'][0]]);
        }

        return $updatedAddress;
    }

    public static function decodeAddressFromJson(string $address)
    {
        if (!\is_array(value: $address)) {
            if (null !== json_decode(json: $address, associative: true)) {
                return json_decode(json: $address, associative: true)[0]['formatted_address'];
            }

            return '';
        }

        return $address[0]['formatted_address'];
    }

    public static function getLocation(string $addressString): ?array
    {
        $address = json_decode(json: $addressString, associative: true);
        if (!\is_array(value: $address)) {
            return null;
        }

        return $address[0]['geometry']['location'] ?? null;
    }

    public static function getFormattedESLocation(string $addressString): ?array
    {
        $location = self::getLocation(addressString: $addressString);

        if (!$location) {
            return null;
        }

        return [
            'lat' => $location['lat'],
            'lon' => $location['lng'],
        ];
    }

    public function reverserGeocodingAddress(float $lat, float $lng)
    {
        $this->checkApiKey();
        $updatedAddress = null;

        $endpoint = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$lng}&key={$this->apiServerKey}";

        $client = new Client();
        $res = $client->request(method: 'GET', uri: $endpoint);

        $content = json_decode(json: $res->getBody()->getContents(), associative: true);

        if ('OK' === $content['status']) {
            $updatedAddress = json_encode(value: [$content['results'][0]]);
        }

        return $updatedAddress;
    }

    public function getReadableAddress(?string $jsonStringAddress = null): string
    {
        if (!$jsonStringAddress) {
            return '';
        }

        $jsonAddress = json_decode(json: $jsonStringAddress, associative: true);
        if (!$jsonAddress[0] ?? null) {
            return '';
        }

        return $jsonAddress[0]['formatted_address'];
    }

    private function checkApiKey(): void
    {
        if (empty($this->apiServerKey) || 'INSERT_A_REAL_SECRET' === $this->apiServerKey) {
            throw new \RuntimeException(message: 'You must provide an API key. Use `SYMFONY_GOOGLE_MAP_SERVER_KEY` with valid Google Map server API key.');
        }
    }
}
