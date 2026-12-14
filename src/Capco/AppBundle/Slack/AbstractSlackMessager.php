<?php

namespace Capco\AppBundle\Slack;

abstract class AbstractSlackMessager
{
    public function send(string $message)
    {
        $ch = curl_init(url: $this->getHook());
        curl_setopt(handle: $ch, option: \CURLOPT_CUSTOMREQUEST, value: 'POST');
        curl_setopt(handle: $ch, option: \CURLOPT_HTTPHEADER, value: ['Content-Type:application/json']);
        curl_setopt(handle: $ch, option: \CURLOPT_POSTFIELDS, value: json_encode(value: ['text' => $message]));

        curl_setopt(handle: $ch, option: \CURLOPT_RETURNTRANSFER, value: true);
        $result = curl_exec(handle: $ch);
        curl_close(handle: $ch);

        return $result;
    }

    abstract protected function getHook(): string;
}
