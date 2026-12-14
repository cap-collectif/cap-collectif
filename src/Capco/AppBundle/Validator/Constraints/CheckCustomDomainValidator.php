<?php

namespace Capco\AppBundle\Validator\Constraints;

use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class CheckCustomDomainValidator extends ConstraintValidator
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function validate($customDomain, Constraint $constraint)
    {
        if (null === $customDomain) {
            return;
        }

        if (!$this->validateSyntax(customDomain: $customDomain)) {
            $this->context->buildViolation(message: $constraint->syntaxNotValid)->addViolation();
        }

        if (!$this->validateCname(customDomain: $customDomain)) {
            $this->context->buildViolation(message: $constraint->cnameNotValid)->addViolation();
        }
    }

    public function validateSyntax(string $customDomain): bool
    {
        // https://stackoverflow.com/questions/10306690/what-is-a-regular-expression-which-will-match-a-valid-domain-name-without-a-subd
        $pattern
            = '/^((?!-))((xn--)?[a-z0-9][a-z0-9-_]{0,61}[a-z0-9]{0,1}\.){0,}(xn--)?([a-z0-9\-]{1,61}|[a-z0-9-]{1,30}\.[a-z]{2,})$/i';

        return preg_match(pattern: $pattern, subject: $customDomain);
    }

    public function validateCname(string $customDomain): bool
    {
        $cname = $this->getProcessOutput(command: "dig -t cname {$customDomain} +short");
        $ipAddress = $this->getProcessOutput(command: "dig -t a {$customDomain} +short");

        $isCnameValid = str_contains(haystack: (string) $cname, needle: 'proxy-fallback.cap-collectif.com.');
        $isIpAddressValid
            = str_contains(haystack: (string) $ipAddress, needle: '104.17.4.91') || str_contains(haystack: (string) $ipAddress, needle: '104.17.3.91');

        return $isCnameValid || $isIpAddressValid;
    }

    private function getProcessOutput(string $command): ?string
    {
        try {
            $commandArray = explode(separator: ' ', string: $command);
            $process = new Process(command: $commandArray);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException(process: $process);
            }

            return $process->getOutput();
        } catch (ProcessFailedException $exception) {
            $this->logger->error(message: __METHOD__ . ' ' . $exception->getMessage());
        }

        return null;
    }
}
