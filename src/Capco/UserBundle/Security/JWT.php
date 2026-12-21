<?php

namespace Capco\UserBundle\Security;

class JWT
{
    private array $header;
    private array $payload;
    private ?string $signature = null;

    public function __construct(string $jwt)
    {
        self::constructFromJWT(jwt: $jwt);
    }

    public function getHeader(): array
    {
        return $this->header;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public static function getPayloadFromJWT(string $token): ?array
    {
        try {
            return (new self(jwt: $token))->getPayload();
        } catch (\RuntimeException) {
            return null;
        }
    }

    public function getSignature(): ?string
    {
        return $this->signature;
    }

    private function constructFromJWT(string $jwt): void
    {
        $split = self::split(jwt: $jwt);
        $header = self::decode(encoded: $split['header']);
        $payload = self::decode(encoded: $split['payload']);
        $signature = $split['signature'];
        if (\is_array(value: $header) && \is_array(value: $payload)) {
            $this->header = $header;
            $this->payload = $payload;
            $this->signature = $signature;
        } else {
            self::throwError(jwt: $jwt);
        }
    }

    private static function decode(string $encoded): ?array
    {
        return json_decode(json: base64_decode(string: $encoded), associative: true);
    }

    /**
     * @return array{header: string, payload: string, signature: string}
     */
    private static function split(string $jwt): array
    {
        $data = explode(separator: '.', string: $jwt);
        if (3 != \count(value: $data)) {
            self::throwError(jwt: $jwt);
        }

        return [
            'header' => $data[0],
            'payload' => $data[1],
            'signature' => $data[2],
        ];
    }

    private static function throwError(string $jwt): never
    {
        throw new \RuntimeException(message: 'invalid JWT : ' . $jwt);
    }
}
