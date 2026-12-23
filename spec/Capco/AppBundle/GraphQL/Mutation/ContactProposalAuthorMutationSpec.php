<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalStatistics;
use Capco\AppBundle\Enum\ContactProposalAuthorErrorCode;
use Capco\AppBundle\GraphQL\Mutation\ContactProposalAuthorMutation;
use Capco\AppBundle\Mailer\Exception\MailerExternalServiceException;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ContactProposalAuthorMessage;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\CaptchaChecker;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\RFCValidation;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PhpSpec\ObjectBehavior;
use PhpSpec\Wrapper\Collaborator;

class ContactProposalAuthorMutationSpec extends ObjectBehavior
{
    public function let(
        ProposalRepository $proposalRepository,
        MailerService $mailerService,
        CaptchaChecker $captchaChecker,
        EmailValidator $emailValidator,
        RequestGuesserInterface $requestGuesser,
        ProposalForm $form,
        Proposal $proposal,
        User $user
    ): void {
        $ip = '0.0.0.1';
        $requestGuesser->getClientIp()->willReturn($ip);
        $captchaChecker->__invoke(captcha: 'fake-captcha', ip: $ip)->willReturn(true);
        $proposal->getForm()->willReturn($form);
        $proposal->getAuthor()->willReturn($user);
        $form->canContact()->willReturn(true);
        $user->getEmail()->willReturn('fake-email');
        $proposalRepository->find(id: GlobalId::fromGlobalId(globalId: 'fake-id')['id'])->willReturn($proposal);
        $emailValidator->isValid(email: 'fake-email', emailValidation: new RFCValidation())->willReturn(true);

        $this->beConstructedWith(
            $proposalRepository,
            $mailerService,
            $captchaChecker,
            $emailValidator,
            $requestGuesser
        );
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(ContactProposalAuthorMutation::class);
    }

    public function it_should_return_an_error_if_the_proposal_does_not_exist(
        ProposalRepository $proposalRepository
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);
        $proposalRepository->find(id: GlobalId::fromGlobalId(globalId: 'fake-id')['id'])->willReturn(null);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => ContactProposalAuthorErrorCode::NON_EXISTING_PROPOSAL]);
    }

    public function it_should_return_an_error_if_the_captcha_is_invalid(
        CaptchaChecker $captchaChecker
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);
        $captchaChecker->__invoke(captcha: 'fake-captcha', ip: '0.0.0.1')->willReturn(false);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => ContactProposalAuthorErrorCode::INVALID_CAPTCHA]);
    }

    public function it_should_return_an_error_if_author_cannot_be_contacted(
        Proposal $proposal,
        ProposalForm $form
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);
        $proposal->getForm()->willReturn($form);
        $form->canContact()->willReturn(false);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => ContactProposalAuthorErrorCode::NO_CONTACT_PROPOSAL]);
    }

    public function it_should_return_an_error_if_the_email_is_invalid(
        EmailValidator $emailValidator
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);

        $emailValidator->isValid(email: 'fake-email', emailValidation: new RFCValidation())->willReturn(false);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => ContactProposalAuthorErrorCode::INVALID_EMAIL_AUTHOR]);
    }

    public function it_should_return_an_error_if_the_email_cannot_be_sent(
        Proposal $proposal,
        User $user,
        MailerService $mailerService
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);

        $mailerService->createAndSendMessage(type: ContactProposalAuthorMessage::class, element: $proposal, params: [
            'sender' => [
                'name' => 'fake-sender-name',
                'email' => 'fake-email',
            ],
            'senderMessage' => 'fake-message',
        ], recipient: $user)->willThrow(new MailerExternalServiceException());
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => ContactProposalAuthorErrorCode::SENDING_FAILED]);
    }

    public function it_should_attach_statistics_to_proposal_on_first_message_sent(
        Proposal $proposal,
        ProposalRepository $proposalRepository,
        User $user,
        MailerService $mailerService
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);
        $proposal->getStatistics()->willReturn(null);
        $proposal->setStatistics(statistics: new ProposalStatistics(nbrOfMessagesSentToAuthor: 1))->shouldBeCalled();
        $proposalRepository->save(proposal: $proposal)->shouldBeCalled()->willReturn(true);
        $mailerService->createAndSendMessage(type: ContactProposalAuthorMessage::class, element: $proposal, params: [
            'sender' => [
                'name' => 'fake-sender-name',
                'email' => 'fake-email',
            ],
            'senderMessage' => 'fake-message',
        ], recipient: $user)->willReturn(true);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => null]);
    }

    public function it_should_increment_number_of_message_sent_if_statistics_already_set(
        Proposal $proposal,
        ProposalRepository $proposalRepository,
        User $user,
        MailerService $mailerService,
        ProposalStatistics $statistics
    ): void {
        $argument = new Argument();

        $argument = $this->mockArguments(argument: $argument);
        $proposal->getStatistics()->willReturn($statistics);
        $statistics->incrementNbrOfMessagesSentToAuthor()->shouldBeCalled();
        $proposalRepository->save(proposal: $proposal)->shouldBeCalled()->willReturn(true);
        $mailerService->createAndSendMessage(type: ContactProposalAuthorMessage::class, element: $proposal, params: [
            'sender' => [
                'name' => 'fake-sender-name',
                'email' => 'fake-email',
            ],
            'senderMessage' => 'fake-message',
        ], recipient: $user)->willReturn(true);
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument)->shouldReturn(['error' => null]);
    }

    /**
     * @return Argument&Collaborator
     */
    private function mockArguments(Argument $argument)
    {
        $argument->offsetSet(offset: 'proposalId', value: 'fake-id');
        $argument->offsetSet(offset: 'captcha', value: 'fake-captcha');
        $argument->offsetSet(offset: 'senderName', value: 'fake-sender-name');
        $argument->offsetSet(offset: 'replyEmail', value: 'fake-email');
        $argument->offsetSet(offset: 'message', value: 'fake-message');

        return $argument;
    }
}
