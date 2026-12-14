<?php

namespace Capco\AppBundle\GraphQL\Mutation\OpinionAdmin;

use Capco\AppBundle\Entity\Answer;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionAppendix;
use Capco\AppBundle\Entity\OpinionTypeAppendixType;
use Capco\AppBundle\Enum\OpinionAdminErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Applies the fields of the former Sonata opinion form (OpinionAdmin::configureFormFields()).
 */
trait OpinionAdminInputTrait
{
    private function applyInput(
        Opinion $opinion,
        Argument $input,
        UserRepository $userRepository,
        ValidatorInterface $validator
    ): ?string {
        // Validate an isolated graph: a later mutation in the same request may flush managed entities.
        $candidate = clone $opinion;
        $candidate->setAppendices(appendices: new ArrayCollection());
        foreach ($opinion->getAppendices() as $appendix) {
            $candidate->addAppendice(appendix: clone $appendix);
        }
        $candidate->setAnswer(answer: $opinion->getAnswer() ? clone $opinion->getAnswer() : null);

        $errorCode = $this->populateOpinion(opinion: $candidate, input: $input, userRepository: $userRepository);
        if (null !== $errorCode) {
            return $errorCode;
        }

        $answer = $candidate->getAnswer();
        if (
            \count(value: $validator->validate(value: $candidate)) > 0
            || ($answer && \count(value: $validator->validate(value: $answer)) > 0)
        ) {
            return OpinionAdminErrorCode::INVALID_DATA;
        }

        // Apply validated input to the original graph, preserving managed answer and appendix identities.
        return $this->populateOpinion(opinion: $opinion, input: $input, userRepository: $userRepository);
    }

    private function populateOpinion(
        Opinion $opinion,
        Argument $input,
        UserRepository $userRepository
    ): ?string {
        $author = $this->findUser(id: $input->offsetGet(offset: 'author'), userRepository: $userRepository);
        $title = trim(string: (string) $input->offsetGet(offset: 'title'));
        $body = (string) $input->offsetGet(offset: 'body');
        if (!$author) {
            return OpinionAdminErrorCode::AUTHOR_NOT_FOUND;
        }
        if ('' === $title || self::isBodyEmpty(body: $body)) {
            return OpinionAdminErrorCode::INVALID_DATA;
        }

        $opinion
            ->setTitle(title: $title)
            ->setBody(body: $body)
            // The back office edits the content with Jodit.
            ->setBodyUsingJoditWysiwyg(bodyUsingJoditWysiwyg: true)
            ->setAuthor(author: $author)
            ->setPosition(position: $input->offsetGet(offset: 'position'))
        ;
        $opinion->setPinned(pinned: (bool) $input->offsetGet(offset: 'pinned'));
        // Clearing the status also clears the reason and the date, as in Sonata.
        $opinion->setTrashedStatus(status: $input->offsetGet(offset: 'trashedStatus'));
        if ($opinion->getTrashedStatus()) {
            $opinion->setTrashedReason(trashedReason: $input->offsetGet(offset: 'trashedReason') ?: null);
        }

        $this->applyAppendices(opinion: $opinion, appendicesInput: $input->offsetGet(offset: 'appendices') ?? []);

        return $this->applyAnswer(opinion: $opinion, answerInput: $input->offsetGet(offset: 'answer'), userRepository: $userRepository);
    }

    private function findUser(?string $id, UserRepository $userRepository): ?User
    {
        if (null === $id || '' === $id) {
            return null;
        }
        $user = $userRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: $id, returnId: true));

        return $user instanceof User ? $user : null;
    }

    /**
     * One appendix per appendix type of the opinion type, in the order of the opinion type, like
     * OpinionController::updateAppendicesForOpinion(). Appendices of another type are removed.
     *
     * @param iterable<array{appendixTypeId: string, body?: ?string}> $appendicesInput
     */
    private function applyAppendices(Opinion $opinion, iterable $appendicesInput): void
    {
        $bodies = [];
        foreach ($appendicesInput as $appendixInput) {
            $bodies[(string) $appendixInput['appendixTypeId']] = $appendixInput['body'] ?? null;
        }

        $appendixTypes = $opinion->getOpinionType()?->getAppendixTypes()?->toArray() ?? [];
        usort(
            array: $appendixTypes,
            callback: fn (OpinionTypeAppendixType $first, OpinionTypeAppendixType $second) => (int) $first->getPosition() <=> (int) $second->getPosition()
        );

        $appendices = new ArrayCollection();
        foreach ($appendixTypes as $opinionTypeAppendixType) {
            $appendixType = $opinionTypeAppendixType->getAppendixType();
            $appendix = $opinion->getAppendices()->filter(
                p: fn (OpinionAppendix $existing) => $existing->getAppendixType() === $appendixType
            )->first() ?: (new OpinionAppendix())->setAppendixType(appendixType: $appendixType);

            if (\array_key_exists(key: (string) $appendixType->getId(), array: $bodies)) {
                $body = $bodies[(string) $appendixType->getId()];
                $appendix->setBody(self::isBodyEmpty(body: $body) ? null : $body);
                $appendix->setBodyUsingJoditWysiwyg(true);
            }
            $appendices->add(element: $appendix);
        }

        // The "appendices" association has orphanRemoval: appendices left out of the collection are deleted.
        foreach ($opinion->getAppendices()->toArray() as $existing) {
            if (!$appendices->contains(element: $existing)) {
                $opinion->removeAppendice(appendix: $existing);
            }
        }
        foreach ($appendices as $appendix) {
            $opinion->addAppendice(appendix: $appendix);
        }
    }

    /**
     * @param null|array{title?: ?string, body: string, author: string} $answerInput
     */
    private function applyAnswer(Opinion $opinion, ?array $answerInput, UserRepository $userRepository): ?string
    {
        if (null === $answerInput) {
            // The "answer" association has orphanRemoval: the former answer is deleted.
            $opinion->setAnswer(answer: null);

            return null;
        }

        // Required, as in Sonata: Answer has the HasAuthor constraint
        $answerAuthor = $this->findUser(id: $answerInput['author'] ?? null, userRepository: $userRepository);
        if (!$answerAuthor) {
            return OpinionAdminErrorCode::AUTHOR_NOT_FOUND;
        }
        if (self::isBodyEmpty(body: $answerInput['body'])) {
            return OpinionAdminErrorCode::INVALID_DATA;
        }

        $answer = $opinion->getAnswer() ?? new Answer();
        $answer
            ->setTitle(trim(string: (string) ($answerInput['title'] ?? '')) ?: null)
            ->setBody($answerInput['body'])
            ->setAuthor($answerAuthor)
        ;
        $opinion->setAnswer(answer: $answer);

        return null;
    }

    private static function isBodyEmpty(?string $body): bool
    {
        // Media-only contents are not empty even though they have no text.
        return '' === trim(string: html_entity_decode(string: strip_tags(string: (string) $body, allowed_tags: '<img><iframe><video><audio>')), characters: " \t\n\r\0\x0B\u{00A0}");
    }
}
