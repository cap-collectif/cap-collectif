<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Model\ReportableInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ReportMutation implements MutationInterface
{
    use MutationTrait;

    final public const REPORTABLE_NOT_FOUND = 'REPORTABLE_NOT_FOUND';
    final public const ALREADY_REPORTED = 'ALREADY_REPORTED';

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly Publisher $publisher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $reportable = $this->getReportable(input: $input, viewer: $viewer);
            self::checkNotAlreadyReported(reportable: $reportable, viewer: $viewer);
            $report = self::generateReporting(reportable: $reportable, input: $input, viewer: $viewer);
            $this->em->persist($report);
            $this->em->flush();
            $this->notify(reporting: $report);

            return ['report' => $report];
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }
    }

    private function getReportable(Arg $input, User $viewer): ReportableInterface
    {
        $reportable = $this->globalIdResolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'reportableId'), userOrAnon: $viewer);
        if (!$reportable instanceof ReportableInterface) {
            throw new UserError(message: self::REPORTABLE_NOT_FOUND);
        }

        return $reportable;
    }

    private static function generateReporting(
        ReportableInterface $reportable,
        Arg $input,
        User $viewer
    ): Reporting {
        $reporting = new Reporting();
        $reporting->setReporter(reporter: $viewer);
        $reporting->setRelatedObject(reportable: $reportable);
        $reporting->setBody(body: $input->offsetGet(offset: 'body'));
        $reporting->setStatus(status: $input->offsetGet(offset: 'type'));

        $reportable->addReport(report: $reporting);

        return $reporting;
    }

    private static function checkNotAlreadyReported(
        ReportableInterface $reportable,
        User $viewer
    ): void {
        foreach ($reportable->getReports() as $report) {
            if ($report->getReporter() === $viewer) {
                throw new UserError(message: self::ALREADY_REPORTED);
            }
        }
    }

    private function notify(Reporting $reporting): void
    {
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::REPORT,
            message: new Message(
                body: json_encode(value: [
                    'reportingId' => $reporting->getId(),
                ])
            )
        );
    }
}
