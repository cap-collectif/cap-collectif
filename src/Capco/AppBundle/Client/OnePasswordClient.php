<?php

declare(strict_types=1);

namespace Capco\AppBundle\Client;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OnePasswordClient
{
    private const FIELD_USERNAME = 'USERNAME';
    private const FIELD_PASSWORD = 'PASSWORD';
    private const MAX_RESPONSE_BODY_LENGTH = 1048576;

    private readonly string $connectUrl;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        string $connectUrl,
        private readonly string $connectToken,
        private readonly string $vaultId,
    ) {
        $this->connectUrl = rtrim(string: trim(string: $connectUrl), characters: '/');
    }

    /**
     * @return array{username: string, password: string}
     */
    public function credentials(string $itemName): array
    {
        $itemName = trim(string: $itemName);
        if ('' === $itemName) {
            throw new \InvalidArgumentException(message: '1Password item name is required.');
        }

        $this->validateConfiguration();

        $items = $this->request(url: $this->itemsUrl());
        $itemId = null;
        foreach ($items as $item) {
            if (!\is_array(value: $item) || ($item['title'] ?? null) !== $itemName) {
                continue;
            }
            $itemId = $item['id'] ?? null;
        }

        if (!\is_string(value: $itemId) || '' === $itemId) {
            throw new \RuntimeException(message: sprintf('1Password item "%s" not found.', $itemName));
        }

        $item = $this->request(url: $this->itemsUrl() . '/' . rawurlencode(string: $itemId));
        $username = null;
        $password = null;
        $fields = $item['fields'] ?? [];
        if (!\is_array(value: $fields)) {
            throw new \RuntimeException(message: sprintf('1Password item "%s" has incomplete login fields.', $itemName));
        }
        foreach ($fields as $field) {
            if (!\is_array(value: $field) || !\is_string(value: $field['value'] ?? null)) {
                continue;
            }
            if (self::FIELD_USERNAME === ($field['purpose'] ?? null)) {
                $username = $field['value'];
            }
            if (self::FIELD_PASSWORD === ($field['purpose'] ?? null)) {
                $password = $field['value'];
            }
        }

        if (null === $username || null === $password || '' === $username || '' === $password) {
            throw new \RuntimeException(message: sprintf('1Password item "%s" has incomplete login fields.', $itemName));
        }
        if ($username !== $itemName) {
            throw new \RuntimeException(message: sprintf('1Password item "%s" username does not match item name.', $itemName));
        }

        return ['username' => $username, 'password' => $password];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function request(string $url): array
    {
        try {
            $response = $this->httpClient->request(method: 'GET', url: $url, options: [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->connectToken,
                ],
                'buffer' => false,
            ]);
            $statusCode = $response->getStatusCode();
        } catch (\Throwable $exception) {
            throw new \RuntimeException(message: '1Password Connect request failed.', code: 0, previous: $exception);
        }

        if ($statusCode < Response::HTTP_OK || $statusCode >= Response::HTTP_MULTIPLE_CHOICES) {
            throw new \RuntimeException(message: sprintf('1Password Connect returned HTTP %d.', $statusCode));
        }

        try {
            $content = '';
            foreach ($this->httpClient->stream(responses: $response) as $chunk) {
                if ($chunk->isTimeout()) {
                    continue;
                }
                if ($chunk->isLast()) {
                    break;
                }

                $chunkContent = $chunk->getContent();
                if (self::MAX_RESPONSE_BODY_LENGTH < \strlen(string: $content) + \strlen(string: $chunkContent)) {
                    $response->cancel();

                    throw new \LengthException(message: '1Password Connect response is too large.');
                }
                $content .= $chunkContent;
            }
        } catch (\LengthException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new \RuntimeException(message: 'Unable to read the 1Password Connect response.', code: 0, previous: $exception);
        }

        try {
            $data = json_decode(json: $content, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new \RuntimeException(message: 'Invalid JSON returned by 1Password Connect.', code: 0, previous: $exception);
        }
        if (!\is_array(value: $data)) {
            throw new \RuntimeException(message: 'Invalid JSON returned by 1Password Connect.');
        }

        return $data;
    }

    private function validateConfiguration(): void
    {
        $parsedUrl = parse_url(url: $this->connectUrl);
        if (
            false === $parsedUrl
            || !isset($parsedUrl['scheme'], $parsedUrl['host'])
            || !\in_array(needle: $parsedUrl['scheme'], haystack: ['http', 'https'], strict: true)
        ) {
            throw new \RuntimeException(message: '1Password Connect URL must be an absolute HTTP(S) URL.');
        }
        if ('' === trim(string: $this->connectToken)) {
            throw new \RuntimeException(message: '1Password Connect token is required.');
        }
        if ('' === trim(string: $this->vaultId)) {
            throw new \RuntimeException(message: '1Password vault ID is required.');
        }
    }

    private function itemsUrl(): string
    {
        return $this->connectUrl . '/v1/vaults/' . rawurlencode(string: $this->vaultId) . '/items';
    }
}
