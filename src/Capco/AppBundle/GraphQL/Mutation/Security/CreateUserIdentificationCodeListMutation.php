<?php

namespace Capco\AppBundle\GraphQL\Mutation\Security;

use Capco\AppBundle\Entity\Security\UserIdentificationCode;
use Capco\AppBundle\Entity\Security\UserIdentificationCodeList;
use Capco\AppBundle\Generator\IdentificationCodeGenerator;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\Security\UserIdentificationCodeRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

class CreateUserIdentificationCodeListMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserIdentificationCodeRepository $codeRepository
    ) {}

    /**
     * @return array<string, UserIdentificationCodeList>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $list = $this->generateListAndCodes(
            name: $input->offsetGet(offset: 'name'),
            owner: $viewer,
            csvData: $input->offsetGet(offset: 'data'),
            codeLength: $input->offsetGet(offset: 'codeLength')
        );
        $this->em->persist($list);
        $this->em->flush();

        return ['userIdentificationCodeList' => $list];
    }

    private function generateListAndCodes(
        string $name,
        User $owner,
        array $csvData,
        ?int $codeLength
    ): UserIdentificationCodeList {
        $list = self::generateList(name: $name, owner: $owner);
        $this->generateUserIdentificationCodesForList(list: $list, csvData: $csvData, codeLength: $codeLength);

        return $list;
    }

    private function generateUserIdentificationCodesForList(
        UserIdentificationCodeList $list,
        array $csvData,
        ?int $codeLength
    ): void {
        $this->addCodesToCsvData(csvData: $csvData, codeLength: $codeLength);
        foreach ($csvData as $csvDatum) {
            $userIdentificationCode = self::generateUserIdentificationCodeFromDatum(csvDatum: $csvDatum);
            $userIdentificationCode->setList(list: $list);
            $list->getCodes()->add($userIdentificationCode);
        }
    }

    private function addCodesToCsvData(array &$csvData, ?int $codeLength): void
    {
        $newCodes = $this->generatePlainCodes(nb: \count(value: $csvData), codeLength: $codeLength);
        foreach ($csvData as $i => $csvDatum) {
            $csvData[$i]['code'] = $newCodes[$i];
        }
    }

    private function generatePlainCodes(int $nb, ?int $codeLength): array
    {
        return IdentificationCodeGenerator::generateArrayOfCodes(
            count: $nb,
            maxLength: $codeLength,
            alreadyExistingCodes: $this->codeRepository->getPlainCodes()
        );
    }

    private static function generateList(string $name, User $owner): UserIdentificationCodeList
    {
        $list = new UserIdentificationCodeList();
        $list->setName(name: $name);
        $list->setOwner(owner: $owner);

        return $list;
    }

    private static function generateUserIdentificationCodeFromDatum(
        array $csvDatum
    ): UserIdentificationCode {
        $userIdentificationCode = new UserIdentificationCode();
        $userIdentificationCode->setIdentificationCode(identificationCode: $csvDatum['code']);
        $userIdentificationCode->hydrate(data: $csvDatum);

        return $userIdentificationCode;
    }
}
