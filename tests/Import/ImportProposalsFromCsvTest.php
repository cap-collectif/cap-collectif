<?php

namespace Capco\Tests\Import;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\Tests\IdentityWebTestCase;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class ImportProposalsFromCsvTest extends IdentityWebTestCase
{
    /** @dataProvider choiceResponses */
    public function testCsvValidationAcceptsOnlyAllowedCustomAnswers(string $type, bool $required, bool $other, string $answer, bool $accepted): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm1');
        self::assertNotNull($form);
        foreach ($form->getRealQuestions() as $existing) {
            $existing->setRequired(false);
        }
        $question = 'majority' === $type ? new SimpleQuestion() : new MultipleChoiceQuestion();
        $question->setType(type: 'majority' === $type ? 'majority' : $type)->setTitle(title: 'Import choice')->setRequired(required: $required);
        if ($question instanceof MultipleChoiceQuestion) {
            $question->setOtherAllowed(otherAllowed: $other);
            $question->addChoice(questionChoice: (new QuestionChoice())->setTitle(title: 'Known choice')->setPosition(position: 0));
        }
        $association = (new QuestionnaireAbstractQuestion())->setProposalForm(proposalForm: $form)->setQuestion(question: $question)->setPosition(position: 100);
        $form->addQuestion(question: $association);
        $this->em->persist($association);
        $media = (new Media())->setName(name: 'Import CSV')->setProviderName(providerName: 'sonata.media.provider.file')->setProviderReference(providerReference: 'test-import-' . bin2hex(string: random_bytes(length: 8)) . '.csv');
        $this->em->persist($media);
        $this->em->flush();
        $this->login(email: $admin->getEmail());
        if ('majority' === $type) {
            $answer = self::getContainer()->get(id: 'translator')->getCatalogue($this->browser->getRequest()->getLocale())->get($answer, 'CapcoAppBundle');
        }
        $headers = array_merge($form->getFieldsUsed(isCliModel: false), $form->getCustomFields(isCliModel: false));
        $values = array_fill_keys(keys: $headers, value: '');
        $title = 'CSV test proposal ' . bin2hex(string: random_bytes(length: 8));
        $values['title'] = $title;
        $values['author'] = $admin->getEmail();
        $values['category'] = 'Politique';
        $values['district'] = 'Nord Saint-Martin';
        $values['body'] = 'A description long enough for a proposal import.';
        $values['Import choice'] = $answer;
        $path = self::getContainer()->getParameter(name: 'kernel.project_dir') . '/public/media/default/0001/01/' . $media->getProviderReference();

        try {
            $handle = fopen(filename: $path, mode: 'w');
            self::assertNotFalse($handle);

            try {
                self::assertNotFalse(fputcsv(stream: $handle, fields: $headers, separator: ';'));
                self::assertNotFalse(fputcsv(stream: $handle, fields: array_values(array: $values), separator: ';'));
            } finally {
                fclose(stream: $handle);
            }

            $result = $this->graphql(query: 'mutation($input: AddProposalsFromCsvInput!) { addProposalsFromCsv(input: $input) { errorCode importableProposals badLines lineErrors { reason field } } }', variables: ['input' => ['proposalFormId' => $form->getId(), 'csvToImport' => $media->getId(), 'dryRun' => true]])['addProposalsFromCsv'];
            self::assertNull($result['errorCode']);
            self::assertSame($accepted ? 1 : 0, $result['importableProposals'], json_encode(value: $result, flags: \JSON_THROW_ON_ERROR));
            self::assertSame($accepted ? [] : [2], $result['badLines']);
            if (!$accepted) {
                self::assertContains(['reason' => 'INVALID_CUSTOM_FIELD', 'field' => 'Import choice'], $result['lineErrors']);
            }
            $this->em->clear();
            self::assertNull($this->em->getRepository(Proposal::class)->findOneBy(criteria: ['title' => $title]));
        } finally {
            if (file_exists(filename: $path)) {
                unlink(filename: $path);
            }
        }
    }

    /** @return iterable<string, array{string, bool, bool, string, bool}> */
    public static function choiceResponses(): iterable
    {
        yield 'unknown choice' => ['radio', true, false, 'Unknown choice', false];

        yield 'free answer enabled' => ['radio', true, true, 'Unknown choice', true];

        yield 'empty optional choice' => ['select', false, false, '', true];

        yield 'empty required choice' => ['select', true, false, '', false];

        yield 'known choice' => ['radio', true, false, 'Known choice', true];

        yield 'valid majority judgement' => ['majority', false, false, 'global-well', true];
    }
}
