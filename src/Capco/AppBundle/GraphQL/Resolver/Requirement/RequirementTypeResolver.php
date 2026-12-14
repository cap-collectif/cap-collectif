<?php

namespace Capco\AppBundle\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\GraphQL\Resolver\TypeResolver;
use GraphQL\Type\Definition\Type;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserError;

class RequirementTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TypeResolver $typeResolver
    ) {}

    public function __invoke(Requirement $requirement): Type
    {
        if (Requirement::CHECKBOX === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'CheckboxRequirement');
        }
        if (Requirement::USAGE_FIRSTNAME === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'UsageFirstnameRequirement');
        }
        if (Requirement::USAGE_LASTNAME === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'UsageLastnameRequirement');
        }
        if (Requirement::FIRSTNAME === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'FirstnameRequirement');
        }
        if (Requirement::LASTNAME === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'LastnameRequirement');
        }
        if (Requirement::PHONE === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'PhoneRequirement');
        }
        if (Requirement::DATE_OF_BIRTH === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'DateOfBirthRequirement');
        }
        if (Requirement::POSTAL_ADDRESS === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'PostalAddressRequirement');
        }
        if (Requirement::IDENTIFICATION_CODE === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'IdentificationCodeRequirement');
        }
        if (Requirement::PHONE_VERIFIED === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'PhoneVerifiedRequirement');
        }
        if (Requirement::FRANCE_CONNECT === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'FranceConnectRequirement');
        }
        if (Requirement::EMAIL_VERIFIED === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'EmailVerifiedRequirement');
        }
        if (Requirement::ZIP_CODE === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'ZipCodeRequirement');
        }
        if (Requirement::CONSENT_PRIVACY_POLICY === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'ConsentPrivacyPolicyRequirement');
        }
        if (Requirement::SSO === $requirement->getType()) {
            return $this->typeResolver->resolve(alias: 'SSORequirement');
        }

        throw new UserError(message: 'Could not resolve type of Requirement.');
    }
}
