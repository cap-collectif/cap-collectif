<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Command\CreateCsvFromLegacyUsersCommand;
use Capco\AppBundle\Command\Service\CronTimeInterval;
use Capco\AppBundle\Enum\LogActionDescription;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Repository\UserRepository;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @Security("is_granted('ROLE_ADMIN')")
 */
class UserController extends CRUDController
{
    private const USER_THRESHOLD = 15000;
    private const CRON_TRIGGER_MINUTE_EARLY = 23;
    private const CRON_TRIGGER_MINUTE_LATE = 53;

    public function __construct(
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
        private readonly CronTimeInterval $cronTimeInterval,
        private readonly SessionInterface $session,
        private readonly ActionLogger $actionLogger,
        private readonly KernelInterface $kernel,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct(breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    public function listAction(Request $request): Response
    {
        $this->actionLogger->log(
            user: $this->getUser(),
            actionType: LogActionType::SHOW,
            description: sprintf('la page %s', LogActionDescription::USERS_LIST)
        );

        return parent::listAction(request: $request);
    }

    public function editAction($id = null): Response
    {
        $object = $this->get(id: UserRepository::class)->find($id);

        if (!$object) {
            throw $this->createNotFoundException(message: 'The user corresponding to this id doesn\'t exist.');
        }

        // Sonata route retained during the Admin Next migration rollout: see "URL Sonata pendant le rollout" in REFONTE_SONATA.md.
        // Every edit link (Sonata list, `adminUrl`...) leads to the Admin Next page when the migration feature flag is enabled.
        // Remove this action, with its template, when the page leaves the rollout.
        if ($this->get(id: Manager::class)->isActive(Manager::unstable__sonata_migration_to_admin_next)) {
            return $this->redirect(url: '/admin-next/user?id=' . GlobalId::toGlobalId(type: 'User', id: $object->getId()));
        }

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/User/edit.html.twig',
            parameters: [
                'action' => 'edit',
                'form' => null,
                'object' => $object,
                'objectId' => $object->getId(),
            ],
            response: null
        );
    }

    public function exportAction(Request $request): Response
    {
        $this->actionLogger->logExport(user: $this->getUser(), description: 'des utilisateurs');

        $this->admin->checkAccess(action: 'export');

        $path = $this->container->getParameter('kernel.project_dir') . '/public/export/users/';
        $filename = 'users.csv';
        $absolutePath = $path . $filename;

        $usersCount = $this->userRepository->count(criteria: []);

        if (($usersCount > self::USER_THRESHOLD) && !file_exists(filename: $absolutePath)) {
            $cronExecutionTime = ((int) (new \DateTime())->format(format: 'i') > self::CRON_TRIGGER_MINUTE_EARLY)
                ? self::CRON_TRIGGER_MINUTE_LATE
                : self::CRON_TRIGGER_MINUTE_EARLY;

            $this->session
                ->getFlashBag()
                ->add('danger', $this->cronTimeInterval->getRemainingCronExecutionTime(cronTriggerMinute: $cronExecutionTime))
            ;

            return $this->redirect(url: $request->headers->get(key: 'referer'));
        }

        if ($usersCount < self::USER_THRESHOLD) {
            $application = new Application(kernel: $this->kernel);
            $application->setAutoExit(boolean: false);

            $input = new ArrayInput(parameters: ['command' => 'capco:export:users']);
            $application->run(input: $input);
        }

        $contentType = 'text/csv';
        $date = date(format: 'Y-m-d');

        $response = $this->file(file: $absolutePath, fileName: $date . '_' . $filename);
        $response->headers->set(key: 'Content-Type', values: $contentType . '; charset=utf-8');

        return $response;
    }

    public function exportLegacyUsersAction(Request $request): Response
    {
        if (!$this->get(id: Manager::class)->isActive(Manager::export_legacy_users)) {
            throw new AccessDeniedException();
        }
        $this->admin->checkAccess(action: 'export');
        $trans = $this->get(id: 'translator');
        $path = $this->container->getParameter('kernel.project_dir') . '/public/export/';
        $filename = CreateCsvFromLegacyUsersCommand::FILENAME;

        if (!file_exists(filename: $path . $filename)) {
            // We create a session for flashBag
            $flashBag = $this->get(id: 'session')->getFlashBag();
            $flashBag->add(
                'danger',
                $trans->trans('project.download.not_yet_generated', [], 'CapcoAppBundle')
            );

            return $this->redirect(url: $request->headers->get(key: 'referer'));
        }
        $absolutePath = $path . $filename;
        $contentType = 'text/csv';
        $date = date(format: 'Y-m-d');

        $response = $this->file(file: $absolutePath, fileName: $date . '_' . $filename);
        $response->headers->set(key: 'Content-Type', values: $contentType . '; charset=utf-8');

        return $response;
    }
}
