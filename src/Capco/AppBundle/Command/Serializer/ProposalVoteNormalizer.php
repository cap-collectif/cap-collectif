<?php

namespace Capco\AppBundle\Command\Serializer;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProposalVoteNormalizer extends BaseNormalizer implements NormalizerInterface
{
    private const EXPORT_CONTRIBUTION_TYPE_NAME = 'export_contribution_type_proposal_vote';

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
        $isProposalVote = $data instanceof ProposalCollectVote || $data instanceof ProposalSelectionVote;

        return isset($context[self::IS_EXPORT_NORMALIZER]) && $isProposalVote && !isset($context['groups']);
    }

    public function normalize($object, $format = null, array $context = [])
    {
        $fullExportData = [];
        $variant = BaseNormalizer::getVariantFromContext(context: $context);
        $isFullExport = ExportVariantsEnum::isFull(variant: $variant);

        /** @var ProposalCollectVote|ProposalSelectionVote $object */
        $isPrivate = $object->isPrivate();

        /** @var null|ContributorInterface $author */
        $author = $object->getContributor();

        $isUser = $author instanceof User;

        $userType = $isUser ? $author->getUserType() : null;

        /** @var CollectStep|SelectionStep $step */
        $step = $object->getStep();
        $position = null;
        if ($step->isVotesRanking()) {
            $position = $object->getPosition();
        }

        if ($isFullExport) {
            $fullExportData = [
                self::EXPORT_PROPOSAL_VOTES_CREATED_AT => $this->getNullableDatetime(dateTime: $object->getCreatedAt()),
                self::EXPORT_PROPOSAL_VOTES_PUBLISHED_AT => $this->getNullableDatetime(dateTime: $object->getPublishedAt()),
                self::EXPORT_PROPOSAL_VOTES_PUBLISHED => $this->getReadableBoolean(value: $object->isPublished()),
                self::EXPORT_PROPOSAL_VOTES_ACCOUNTED => $this->getReadableBoolean(value: $object->getIsAccounted()),
                self::EXPORT_PROPOSAL_VOTES_ANONYMOUS => $this->getReadableBoolean(value: $isPrivate),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_ID => $author->getId(),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_USERNAME => $this->contributorNameResolver->resolveUsername(contributor: $author),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_IS_EMAIL_CONFIRMED => $this->getReadableBoolean(value: $author->isEmailConfirmed()),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_IS_PHONE_CONFIRMED => $this->getReadableBoolean(value: $author->isPhoneConfirmed()),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_USER_TYPE_ID => $userType?->getId(),
                self::EXPORT_PROPOSAL_VOTES_AUTHOR_USER_TYPE_NAME => $userType?->getName(),
            ];
        }

        $fullExportData[self::EXPORT_PROPOSAL_VOTES_ID] = $object->getId();
        $fullExportData[self::EXPORT_PROPOSAL_VOTES_RANKING] = null !== $position ? $position + 1 : null;
        $fullExportData[self::EXPORT_CONTRIBUTION_TYPE] = $this->translator->trans(id: self::EXPORT_CONTRIBUTION_TYPE_NAME);

        return $this->translateHeaders(array: array_merge($fullExportData, array_keys(array: $context['questionsResponses'])));
    }
}
