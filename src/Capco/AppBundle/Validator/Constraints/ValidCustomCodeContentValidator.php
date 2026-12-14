<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class ValidCustomCodeContentValidator extends ConstraintValidator
{
    private const ROOT_TAGS_ALLOWED = ['style', 'script', 'noscript'];

    public function validate($content, Constraint $constraint): void
    {
        if (null === $content || '' === trim(string: (string) $content)) {
            return;
        }

        $previous = libxml_use_internal_errors(use_errors: true);
        $document = new \DOMDocument();
        $loaded = $document->loadHTML(
            source: '<!DOCTYPE html><html><body>' . $content . '</body></html>',
            options: \LIBXML_HTML_NOIMPLIED | \LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors(use_errors: $previous);

        if (!$loaded) {
            $this->addViolation(constraint: $constraint);

            return;
        }

        $html = $document->documentElement;
        $bodies = $document->getElementsByTagName(qualifiedName: 'body');
        $body = $bodies->item(index: 0);
        if (
            !$html instanceof \DOMElement
            || 'html' !== $html->tagName
            || 1 !== $document->getElementsByTagName(qualifiedName: 'html')->length
            || 1 !== $bodies->length
            || !$body instanceof \DOMElement
            || $body->parentNode !== $html
        ) {
            $this->addViolation(constraint: $constraint);

            return;
        }

        // libxml may move nodes outside the first body when repairing malformed HTML.
        foreach ([$document, $html] as $parent) {
            foreach ($parent->childNodes as $node) {
                if (
                    $node === $html || $node === $body
                    || $node instanceof \DOMDocumentType
                    || $node instanceof \DOMComment
                    || ($node instanceof \DOMText && '' === trim(string: $node->textContent))
                ) {
                    continue;
                }

                $this->addViolation(constraint: $constraint);

                return;
            }
        }

        foreach ($body->childNodes as $node) {
            if ($node instanceof \DOMText && '' === trim(string: $node->textContent)) {
                continue;
            }

            if ($node instanceof \DOMComment) {
                continue;
            }

            if (!$node instanceof \DOMElement) {
                $this->addViolation(constraint: $constraint);

                return;
            }

            if (!\in_array(needle: strtolower(string: $node->tagName), haystack: self::ROOT_TAGS_ALLOWED, strict: true)) {
                $this->addViolation(constraint: $constraint);

                return;
            }
        }
    }

    private function addViolation(Constraint $constraint): void
    {
        $this->context->buildViolation(message: $constraint->message)->addViolation();
    }
}
