<?php

namespace Capco\AppBundle\Client;

class DeployerClient
{
    public function __construct(
        private readonly ?string $deployerBaseUrl,
        private readonly string $instanceName,
        private readonly string $token
    ) {}

    public function updateCurrentDomain(string $customDomain): int
    {
        if (!$this->deployerBaseUrl) {
            throw new \RuntimeException(message: 'You need to set deployer URL to use this.', code: 1);
        }

        $endpoint = "{$this->deployerBaseUrl}/instances/{$this->instanceName}/urls/token";

        $curl = curl_init();
        curl_setopt_array(handle: $curl, options: [
            \CURLOPT_URL => $endpoint,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_CUSTOMREQUEST => 'POST',
            \CURLOPT_POSTFIELDS => "{\"name\":\"{$customDomain}\"}",
            \CURLOPT_HTTPHEADER => [
                'content-type: application/json',
                "auth-token: {$this->token}",
            ],
        ]);

        curl_exec(handle: $curl);
        $statusCode = curl_getinfo(handle: $curl, option: \CURLINFO_HTTP_CODE);
        $err = curl_error(handle: $curl);
        curl_close(handle: $curl);

        if ($err) {
            throw new \RuntimeException(message: "cURL Error #: {$err}");
        }

        return $statusCode;
    }
}
