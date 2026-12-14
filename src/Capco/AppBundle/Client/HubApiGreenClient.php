<?php

namespace Capco\AppBundle\Client;

use Capco\AppBundle\Entity\HubMetadata;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class HubApiGreenClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $hubApiGreenUrl,
        private readonly OnePasswordClient $onePasswordClient,
        private readonly string $instanceName
    ) {}

    public function associateFolder(OtherStep $step, HubMetadata $metadata, string $consultationUrl): void
    {
        $payload = [
            'instance_name' => $this->instanceName,
            'folderNumber' => $metadata->getFolderNumber(),
            'aiotCode' => $metadata->getAiotCode(),
            'stepId' => $step->getId(),
            'consultationUrl' => $consultationUrl,
            'emailContact' => $metadata->getContactEmail(),
        ];

        $this->request(path: '/api/v1/folder-links', payload: $payload, operation: 'folder association', stepId: $step->getId());
    }

    public function updateConsultationDates(CollectStep $step, HubMetadata $metadata): void
    {
        $this->request(
            path: '/api/v1/folder-links/' . $metadata->getFolderNumber() . '/metadata',
            payload: [
                'consultationStartDate' => $step->getStartAt()?->format(format: 'Y-m-d'),
                'consultationEndDate' => $step->getEndAt()?->format(format: 'Y-m-d'),
            ],
            operation: 'consultation dates update',
            stepId: $step->getId(),
            method: 'PUT'
        );
    }

    public function updateConsultationUrl(string $consultationUrl, HubMetadata $metadata): void
    {
        $this->request(
            path: '/api/v1/folder-links/' . $metadata->getFolderNumber() . '/metadata',
            payload: ['consultationUrl' => $consultationUrl],
            operation: 'consultation URL update',
            stepId: $metadata->getStep()?->getId() ?? 'unknown',
            method: 'PUT'
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function request(string $path, array $payload, string $operation, string $stepId, string $method = 'POST'): void
    {
        $credentials = $this->onePasswordClient->credentials(itemName: $this->instanceName);
        $response = $this->httpClient->request(method: $method, url: rtrim(string: $this->hubApiGreenUrl, characters: '/') . $path, options: [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'auth_basic' => [$credentials['username'], $credentials['password']],
            'json' => $payload,
        ]);

        $statusCode = $response->getStatusCode();
        if ($statusCode < Response::HTTP_OK || $statusCode >= Response::HTTP_MULTIPLE_CHOICES) {
            $responseBody = trim(string: $response->getContent(throw: false));
            $this->logger->error(message: sprintf('Hub API Green %s failed.', $operation), context: [
                'statusCode' => $statusCode,
                'stepId' => $stepId,
                'response' => $responseBody,
            ]);

            throw new \RuntimeException(
                message: '' !== $responseBody
                    ? $responseBody
                    : sprintf('Hub API Green %s failed with status %d.', $operation, $statusCode),
                code: $statusCode
            );
        }
    }
}
