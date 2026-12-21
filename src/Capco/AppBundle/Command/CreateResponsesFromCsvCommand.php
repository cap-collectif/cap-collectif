<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Helper\ConvertCsvToArray;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class CreateResponsesFromCsvCommand extends Command
{
    public function __construct(
        private readonly ContainerInterface $container
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:import:responses-from-csv')
            ->setDescription(description: 'Import responses from CSV file')
            ->addOption(
                name: 'force',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the rebuild'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        return $this->import(input: $input, output: $output);
    }

    protected function import(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->getOption(name: 'force')) {
            $output->writeln(messages: 'Please set the --force option to run this command');

            return 1;
        }

        $em = $this->getContainer()
            ->get(id: 'doctrine')
            ->getManager()
        ;

        $responses = $this->getContainer()
            ->get(id: ConvertCsvToArray::class)
            ->convert('pjl/responses.csv', ';')
        ;
        foreach ($responses as $row) {
            /** @var User $author */
            $author = $this->getContainer()
                ->get(id: UserRepository::class)
                ->findOneBy(['email' => $row['email']])
            ;
            if (!$author) {
                $output->writeln(
                    messages: 'Author '
                    . $row['email']
                    . ' does not exist. Create it manually before importing.'
                );

                return 1;
            }

            /** @var Questionnaire $questionnaire */
            $questionnaire = $this->getContainer()
                ->get(id: QuestionnaireRepository::class)
                ->find($row['questionnaire_id'])
            ;
            if (!$questionnaire) {
                $output->writeln(
                    messages: 'Questionnaire '
                    . $row['questionnaire_id']
                    . ' does not exist. Create it manually before importing.'
                );

                return 1;
            }
            $reply = $this->getContainer()
                ->get(id: ReplyRepository::class)
                ->findOneBy([
                    'author' => $author,
                    'questionnaire' => $questionnaire,
                ])
            ;
            if (!$reply) {
                $reply = new Reply();
                $reply->setAuthor(author: $author);
                $reply->setQuestionnaire(questionnaire: $questionnaire);
                $reply->setCreatedAt(
                    createdAt: \DateTime::createFromFormat(format: 'Y-m-d H:i:s', datetime: $row['created_at'])
                );
                $reply->setPrivate(private: $row['private']);
                $em->persist($reply);
            }

            /** @var AbstractQuestion $question */
            $question = $this->getContainer()
                ->get(id: AbstractQuestionRepository::class)
                ->find($row['question_id'])
            ;
            $response = new ValueResponse();
            $response->setReply(reply: $reply);
            $response->setQuestion(question: $question);
            $response->setValue(value: $row['value']);
            $em->persist($response);
            $em->flush();
        }

        $output->writeln(messages: \count(value: $responses) . ' responses have been created !');

        return 0;
    }

    private function getContainer(): ContainerInterface
    {
        return $this->container;
    }
}
