<?php

namespace Capco\AppBundle\GraphQL\Resolver\Type;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\HttpRedirect;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Mediator;
use Capco\AppBundle\Entity\MenuItem;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Section\SectionCarrouselElement;
use Capco\AppBundle\Entity\SmsCredit;
use Capco\AppBundle\Entity\SmsOrder;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\PresentationStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\GraphQL\Resolver\ContributorTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\District\DistrictTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\Question\QuestionTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\Reply\ReplyTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\RequirementTypeResolver;
use Capco\AppBundle\GraphQL\Resolver\Response\ResponseResolver;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class NodeTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver,
        private readonly RequirementTypeResolver $requirementTypeResolver,
        private readonly QuestionTypeResolver $questionTypeResolver,
        private readonly ResponseResolver $responseTypeResolver,
        private readonly ReplyTypeResolver $replyTypeResolver,
        private readonly DistrictTypeResolver $districtTypeResolver,
        private readonly ContributorTypeResolver $contributorTypeResolver
    ) {}

    public function __invoke($node): Type
    {
        $currentSchemaName = $this->typeResolver->getCurrentSchemaName();
        if ($node instanceof Project) {
            if ('public' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PublicProject');
            }

            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProject');
            }

            return $this->typeResolver->resolve(alias: 'InternalProject');
        }
        if ($node instanceof Questionnaire) {
            if ('public' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PublicQuestionnaire');
            }

            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewQuestionnaire');
            }

            return $this->typeResolver->resolve(alias: 'InternalQuestionnaire');
        }
        if ($node instanceof Opinion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewOpinion');
            }

            return $this->typeResolver->resolve(alias: 'InternalOpinion');
        }
        if ($node instanceof OpinionType) {
            return $this->typeResolver->resolve(alias: 'Section');
        }
        if ($node instanceof Proposal) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewProposal');
            }

            return $this->typeResolver->resolve(alias: 'InternalProposal');
        }
        if ($node instanceof OpinionVersion) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewVersion');
            }

            return $this->typeResolver->resolve(alias: 'InternalVersion');
        }
        if ($node instanceof Argument) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewArgument');
            }

            return $this->typeResolver->resolve(alias: 'InternalArgument');
        }
        if ($node instanceof Source) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewSource');
            }

            return $this->typeResolver->resolve(alias: 'InternalSource');
        }
        if ($node instanceof Reporting) {
            return $this->typeResolver->resolve(alias: 'Reporting');
        }
        if ($node instanceof Organization) {
            return $this->typeResolver->resolve(alias: 'InternalOrganization');
        }
        if ($node instanceof User) {
            if ('public' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PublicUser');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewUser');
            }

            return $this->typeResolver->resolve(alias: 'InternalUser');
        }

        if ($node instanceof Comment) {
            return $this->typeResolver->resolve(alias: 'Comment');
        }

        if ($node instanceof ProposalForm) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewProposalForm');
            }

            return $this->typeResolver->resolve(alias: 'InternalProposalForm');
        }

        if ($node instanceof Group) {
            return $this->typeResolver->resolve(alias: 'Group');
        }
        if ($node instanceof HttpRedirect) {
            return $this->typeResolver->resolve(alias: 'InternalHttpRedirect');
        }

        if ($node instanceof SelectionStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewSelectionStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalSelectionStep');
        }

        if ($node instanceof CollectStep) {
            if (\in_array(needle: $currentSchemaName, haystack: ['public', 'preview'], strict: true)) {
                return $this->typeResolver->resolve(alias: 'PreviewCollectStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalCollectStep');
        }
        if ($node instanceof PresentationStep) {
            return $this->typeResolver->resolve(alias: 'PresentationStep');
        }
        if ($node instanceof QuestionnaireStep) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewQuestionnaireStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalQuestionnaireStep');
        }
        if ($node instanceof Consultation) {
            if ('public' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PublicConsultation');
            }
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewConsultation');
            }

            return $this->typeResolver->resolve(alias: 'InternalConsultation');
        }

        if ($node instanceof ConsultationStep) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewConsultationStep');
            }

            return $this->typeResolver->resolve(alias: 'InternalConsultationStep');
        }
        if ($node instanceof OtherStep) {
            return $this->typeResolver->resolve(alias: 'OtherStep');
        }
        if ($node instanceof RankingStep) {
            return $this->typeResolver->resolve(alias: 'RankingStep');
        }
        if ($node instanceof Event) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewEvent');
            }

            return $this->typeResolver->resolve(alias: 'InternalEvent');
        }

        if ($node instanceof Reply) {
            return $this->replyTypeResolver->__invoke(reply: $node);
        }

        if ($node instanceof Follower) {
            return $this->typeResolver->resolve(alias: 'Follower');
        }
        if ($node instanceof Post) {
            return $this->typeResolver->resolve(alias: 'InternalPost');
        }
        if ($node instanceof AbstractQuestion) {
            return $this->questionTypeResolver->__invoke(question: $node);
        }
        if ($node instanceof AbstractResponse) {
            return $this->responseTypeResolver->__invoke(response: $node);
        }

        if ($node instanceof Requirement) {
            return $this->requirementTypeResolver->__invoke(requirement: $node);
        }
        if ($node instanceof Oauth2SSOConfiguration) {
            return $this->typeResolver->resolve(alias: 'InternalOauth2SSOConfiguration');
        }

        if ($node instanceof QuestionChoice) {
            if ('preview' === $currentSchemaName) {
                return $this->typeResolver->resolve(alias: 'PreviewQuestionChoice');
            }

            return $this->typeResolver->resolve(alias: 'InternalQuestionChoice');
        }

        if ($node instanceof UserInvite) {
            return $this->typeResolver->resolve(alias: 'UserInvite');
        }

        if ($node instanceof MailingList) {
            return $this->typeResolver->resolve(alias: 'MailingList');
        }

        if ($node instanceof EmailingCampaign) {
            return $this->typeResolver->resolve(alias: 'EmailingCampaign');
        }

        if ($node instanceof Debate) {
            return $this->typeResolver->resolve(alias: 'InternalDebate');
        }

        if ($node instanceof DebateStep) {
            return $this->typeResolver->resolve(alias: 'InternalDebateStep');
        }

        if ($node instanceof DebateOpinion) {
            return $this->typeResolver->resolve(alias: 'InternalDebateOpinion');
        }

        if ($node instanceof DebateArgument) {
            return $this->typeResolver->resolve(alias: 'InternalDebateArgument');
        }

        if ($node instanceof DebateAnonymousArgument) {
            return $this->typeResolver->resolve(alias: 'InternalDebateAnonymousArgument');
        }

        if ($node instanceof DebateArticle) {
            return $this->typeResolver->resolve(alias: 'InternalDebateArticle');
        }

        if ($node instanceof SmsOrder) {
            return $this->typeResolver->resolve(alias: 'InternalSmsOrder');
        }

        if ($node instanceof SmsCredit) {
            return $this->typeResolver->resolve(alias: 'InternalSmsCredit');
        }

        if ($node instanceof ProposalDistrict) {
            return $this->typeResolver->resolve(alias: 'ProposalDistrict');
        }

        if ($node instanceof GlobalDistrict) {
            return $this->districtTypeResolver->__invoke(district: $node);
        }

        if ($node instanceof Participant) {
            return $this->typeResolver->resolve(alias: 'InternalParticipant');
        }

        if ($node instanceof Mediator) {
            return $this->typeResolver->resolve(alias: 'InternalMediator');
        }

        if ($node instanceof ContributorInterface) {
            return $this->contributorTypeResolver->__invoke(node: $node);
        }

        if ($node instanceof MenuItem) {
            return $this->typeResolver->resolve(alias: 'InternalMenuItem');
        }

        if ($node instanceof UserType) {
            return $this->typeResolver->resolve(alias: 'UserType');
        }

        if ($node instanceof ProposalSelectionVote || $node instanceof ProposalCollectVote) {
            return $this->typeResolver->resolve(alias: 'InternalProposalVote');
        }

        if ($node instanceof SectionCarrouselElement) {
            return $this->typeResolver->resolve(alias: 'SectionCarrouselElement');
        }

        if ($node instanceof VocalContribution) {
            return $this->typeResolver->resolve(alias: 'InternalVocalContribution');
        }

        throw new UserError(message: 'Could not resolve type of Node.');
    }
}
