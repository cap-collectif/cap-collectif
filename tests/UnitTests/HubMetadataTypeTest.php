<?php

namespace CapcoTests\UnitTests;

use Capco\AppBundle\Entity\HubMetadata;
use Capco\AppBundle\Form\HubMetadataType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\CoreExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks project metadata requirements through the form public validation result using real
 * domain data.
 */
class HubMetadataTypeTest extends TestCase
{
    public function testMetadataIsOptionalWhenAssociationIsDisabled(): void
    {
        $form = $this->createForm(required: false);
        $form->submit(submittedData: [
            'enabled' => false,
            'aiotCode' => '',
            'folderNumber' => '',
            'contactEmail' => '',
        ]);

        self::assertTrue($form->isValid());
    }

    public function testMetadataIsRequiredWhenAssociationIsEnabled(): void
    {
        $form = $this->createForm(required: true);
        $form->submit(submittedData: [
            'enabled' => true,
            'aiotCode' => '',
            'folderNumber' => '',
            'contactEmail' => '',
        ]);

        self::assertFalse($form->isValid());
    }

    private function createForm(bool $required): FormInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(extension: new CoreExtension())
            ->addExtension(extension: new ValidatorExtension(validator: Validation::createValidator()))
            ->getFormFactory()
            ->create(type: HubMetadataType::class, data: new HubMetadata(), options: [
                'hub_metadata_required' => $required,
            ])
        ;
    }
}
