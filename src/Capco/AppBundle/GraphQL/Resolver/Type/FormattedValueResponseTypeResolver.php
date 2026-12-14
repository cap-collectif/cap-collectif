<?php

namespace Capco\AppBundle\GraphQL\Resolver\Type;

use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Enum\MajorityVoteTypeEnum;
use Capco\AppBundle\Utils\Text;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormattedValueResponseTypeResolver implements QueryInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {}

    public function __invoke(ValueResponse $response): ?string
    {
        if (null === $response->getValue()) {
            return null;
        }

        if (\is_string(value: $response->getValue())) {
            $question = $response->getQuestion();
            if (
                $question
                && AbstractQuestion::QUESTION_TYPE_MAJORITY_DECISION === $question->getType()
            ) {
                return Text::htmlToString(
                    str: $this->translator->trans(
                        id: MajorityVoteTypeEnum::toI18nKey(value: $response->getValue()),
                        parameters: [],
                        domain: 'CapcoAppBundle'
                    )
                );
            }

            if ($question && AbstractQuestion::QUESTION_TYPE_EDITOR === $question->getType()) {
                return Text::htmlToCsvText(str: $response->getValue());
            }

            return Text::htmlToString(str: $response->getValue());
        }

        $value = $response->getValue();
        $filtered = array_filter(
            array: array_merge($value['labels'] ?? [], [$value['other'] ?? []]),
            callback: fn ($label) => $label
        );
        $labels = [];

        foreach ($filtered as $key => $label2) {
            $labels[$key] = Text::htmlToString(str: $label2);
        }

        return implode(separator: ', ', array: $labels);
    }
}
