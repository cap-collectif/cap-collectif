<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Exception\VocalContributionUploadException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class VocalContributionDurationResolver
{
    public function getDuration(UploadedFile $file): ?float
    {
        $lines = $this->probe(file: $file, arguments: ['-show_entries', 'stream=codec_type:format=duration']);
        if (null === $lines) {
            return null;
        }

        $duration = null;
        $hasAudioStream = false;
        foreach ($lines as $line) {
            if ('audio' === $line) {
                $hasAudioStream = true;
            } elseif ('video' === $line) {
                // Browsers record audio-only files: a video stream is never expected
                throw new VocalContributionUploadException(errorCode: 'INVALID_VOICE_MESSAGE', statusCode: Response::HTTP_UNPROCESSABLE_ENTITY);
            } elseif (is_numeric(value: $line)) {
                $duration = (float) $line;
            }
        }

        if (!$hasAudioStream) {
            throw new VocalContributionUploadException(errorCode: 'INVALID_VOICE_MESSAGE', statusCode: Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // A WebM recorded by MediaRecorder has no duration in its header ("N/A"): use the end of the last audio packet
        if (null === $duration) {
            $packets = $this->probe(file: $file, arguments: ['-select_streams', 'a:0', '-show_entries', 'packet=pts_time,duration_time']);
            if (null === $packets) {
                return null;
            }
            $duration = $this->getLastAudioPacketEnd(packets: $packets);
        }

        if (null === $duration) {
            throw new VocalContributionUploadException(errorCode: 'INVALID_VOICE_MESSAGE', statusCode: Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $duration;
    }

    /**
     * @param string[] $packets
     */
    private function getLastAudioPacketEnd(array $packets): ?float
    {
        $end = null;
        foreach ($packets as $line) {
            [$pts, $duration] = array_pad(array: explode(separator: '|', string: $line), length: 2, value: '');
            if (is_numeric(value: $pts)) {
                $end = max($end ?? 0.0, (float) $pts + (is_numeric(value: $duration) ? (float) $duration : 0.0));
            }
        }

        return $end;
    }

    /**
     * @param string[] $arguments
     *
     * @return null|string[] the non-empty output lines, or null when probing timed out
     */
    private function probe(UploadedFile $file, array $arguments): ?array
    {
        $process = new Process(command: [
            'ffprobe',
            '-v',
            'error',
            ...$arguments,
            '-of',
            'compact=p=0:nk=1',
            $file->getPathname(),
        ]);
        $process->setTimeout(timeout: 3);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            // Accept the upload after trusted file validation when probing exceeds the request budget.
            return null;
        } catch (\Throwable) {
            throw new VocalContributionUploadException(errorCode: 'INVALID_VOICE_MESSAGE', statusCode: Response::HTTP_BAD_REQUEST);
        }

        if (!$process->isSuccessful()) {
            throw new VocalContributionUploadException(errorCode: 'INVALID_VOICE_MESSAGE', statusCode: Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $mappedValues = [];

        foreach (preg_split(pattern: '/\R/', subject: trim(string: $process->getOutput())) ?: [] as $key => $value) {
            $mappedValues[$key] = \trim(string: $value);
        }

        return array_values(array: array_filter(array: $mappedValues));
    }
}
