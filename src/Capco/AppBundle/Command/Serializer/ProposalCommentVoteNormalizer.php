<?php

declare(strict_types=1);

namespace Capco\AppBundle\Command\Serializer;

use Capco\AppBundle\Entity\CommentVote;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProposalCommentVoteNormalizer extends BaseNormalizer implements NormalizerInterface
{
    private const EXPORT_CONTRIBUTION_TYPE_NAME = 'export_contribution_type_proposal_comment_vote';

    public function __construct(
        TranslatorInterface $translator
    ) {
        parent::__construct(translator: $translator);
    }

    /**
     * @param array<string, null|bool|string> $context
     * @param mixed                           $data
     * @param null|mixed                      $format
     */
    public function supportsNormalization($data, $format = null, array $context = []): bool
    {
        return isset($context[self::IS_EXPORT_NORMALIZER])
            && $data instanceof CommentVote
            && $data->getRelated() instanceof ProposalComment
            && !isset($context['groups']);
    }

    public function normalize($object, $format = null, array $context = [])
    {
        $fullExportData = [];
        $variant = BaseNormalizer::getVariantFromContext(context: $context);
        $isFullExport = ExportVariantsEnum::isFull(variant: $variant);

        $commentAuthor = $object->getAuthor();
        $commentAuthorUserType = $commentAuthor?->getUserType();

        if ($isFullExport) {
            $fullExportData = [
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_ID => $object->getId(),
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_CREATED_AT => $this->getNullableDatetime(dateTime: $object->getCreatedAt()),
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_PUBLISHED_AT => $this->getNullableDatetime(dateTime: $object->getPublishedAt()),
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_AUTHOR_ID => $commentAuthor?->getId(),
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_AUTHOR_USERNAME => $this->contributorNameResolver->resolveUsername(contributor: $commentAuthor),
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_AUTHOR_IS_EMAIL_CONFIRMED => null !== $commentAuthor ? $this->getReadableBoolean(value: $commentAuthor->isEmailConfirmed()) : null,
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_AUTHOR_USER_TYPE_ID => $commentAuthorUserType ? $commentAuthorUserType->getId() : null,
                self::EXPORT_PROPOSAL_COMMENTS_VOTE_AUTHOR_USER_TYPE_NAME => $commentAuthorUserType ? $commentAuthorUserType->getName() : null,
            ];
        }

        $fullExportData[self::EXPORT_CONTRIBUTION_TYPE] = $this->translator->trans(id: self::EXPORT_CONTRIBUTION_TYPE_NAME);

        return $this->translateHeaders(array: $fullExportData, excludedKeys: array_keys(array: $context['questionsResponses']));
    }
}
