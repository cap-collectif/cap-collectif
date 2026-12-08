import React from 'react'
import {
  Box,
  Button,
  ButtonQuickAction,
  CapUIIcon,
  CapUIIconSize,
  Checkbox,
  Icon,
  Flex,
  Input,
  Text,
  ButtonGroup,
} from '@cap-collectif/ui'
import { useIntl } from 'react-intl'
import { UseFieldArrayRemove } from 'react-hook-form/dist/types/fieldArray'
import { useFormContext } from 'react-hook-form'

type Props = {
  allowOptional: boolean
  id: string
  index: number
  remove: UseFieldArrayRemove
}

const CheckBoxRequirementItem: React.FC<Props> = ({ id, index, remove, allowOptional }) => {
  const { register, watch, setValue } = useFormContext()
  const intl = useIntl()
  const labelValue = watch(`requirements.${index}.label`)
  const [isEditing, setIsEditing] = React.useState(() => !labelValue)
  const optionalLabel = intl.formatMessage({ id: 'global.optional', defaultMessage: 'Facultatif' }).trim()

  const toggleEditing = () => {
    setIsEditing(oldValue => !oldValue)
  }

  return (
    <Box p={4} bg="white">
      <Flex spacing={4} alignItems="center" justifyContent="space-between">
        {isEditing ? (
          <>
            <Flex alignItems="center">
              <Icon name={CapUIIcon.CheckO} size={CapUIIconSize.Md} color="gray.600" flexShrink={0} aria-hidden />
              <Input
                type="text"
                width="280px"
                placeholder={intl.formatMessage({ id: 'enter-label' })}
                {...register(`requirements.${index}.label`)}
              />
            </Flex>
            <Button onClick={toggleEditing}>{intl.formatMessage({ id: 'global.validate' })}</Button>
          </>
        ) : (
          <>
            <Flex alignItems="center">
              <Icon name={CapUIIcon.CheckO} size={CapUIIconSize.Md} color="gray.600" flexShrink={0} aria-hidden />
              <Text color="gray.700" fontWeight={400}>
                {labelValue}
              </Text>
            </Flex>
            <ButtonGroup>
              <ButtonQuickAction
                onClick={() => setIsEditing(true)}
                icon={CapUIIcon.Pencil}
                label={intl.formatMessage({ id: 'global.edit' })}
                variantColor="primary"
              />
              <ButtonQuickAction
                onClick={() => remove(index)}
                icon={CapUIIcon.Trash}
                label={intl.formatMessage({ id: 'global.delete' })}
                variantColor="danger"
              />
            </ButtonGroup>
          </>
        )}
      </Flex>
      {allowOptional && (
        <Box pl={5}>
          <Checkbox
            id={`${id || index}-optional`}
            checked={watch(`requirements.${index}.optional`) ?? false}
            onChange={e =>
              setValue(`requirements.${index}.optional`, (e.target as HTMLInputElement).checked, { shouldDirty: true })
            }
          >
            <Text as="span" color="gray.600" fontWeight={400}>
              {optionalLabel.charAt(0).toLocaleUpperCase(intl.locale) + optionalLabel.slice(1)}
            </Text>
          </Checkbox>
        </Box>
      )}
    </Box>
  )
}

export default CheckBoxRequirementItem
