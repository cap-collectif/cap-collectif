import { yupResolver } from '@hookform/resolvers/yup'
import UpdateHomePageProjectsSectionConfigurationMutation from '@mutations/UpdateHomePageProjectsSectionConfigurationMutation'
import { act, renderHook, waitFor } from '@testing-library/react'
import { useForm } from 'react-hook-form'
import type { IntlShape } from 'react-intl'
import { submitProjectsSection } from './saveProjectsSection'
import { getProjectsSectionSchema } from './schema'
import { ProjectsSectionFormValues, TEASER_MAX_LENGTH } from './utils'

jest.mock('@mutations/UpdateHomePageProjectsSectionConfigurationMutation', () => ({
  __esModule: true,
  default: { commit: jest.fn() },
}))
// The resolver of the page, from its CommonJS build: Jest does not transform the ES modules of node_modules
jest.mock('@hookform/resolvers/yup', () => jest.requireActual('@hookform/resolvers/yup/dist/yup.js'))
jest.mock('@hookform/resolvers', () => jest.requireActual('@hookform/resolvers/dist/resolvers.js'))

type Response = Awaited<ReturnType<typeof UpdateHomePageProjectsSectionConfigurationMutation.commit>>

const updateSection = UpdateHomePageProjectsSectionConfigurationMutation.commit as jest.MockedFunction<
  typeof UpdateHomePageProjectsSectionConfigurationMutation.commit
>

const intl = { formatMessage: ({ id }: { id: string }) => id } as IntlShape
const locales = [{ code: 'FR_FR' }, { code: 'EN_GB' }] as const
const SUCCESS = { updateHomePageProjectsSectionConfiguration: { errorCode: null } } as unknown as Response

const getValues = (overrides: Partial<ProjectsSectionFormValues> = {}): ProjectsSectionFormValues => ({
  position: 1,
  displayMode: { labels: ['MOST_RECENT'] },
  nbObjects: 3,
  enabled: true,
  projects: [],
  'FR_FR-title': 'Projets',
  'FR_FR-teaser': '',
  'EN_GB-title': 'Projects',
  'EN_GB-teaser': '',
  ...overrides,
})

const getDeferred = <T>() => {
  let resolve: (value: T) => void = () => {}
  const promise = new Promise<T>(resolvePromise => {
    resolve = resolvePromise
  })

  return { promise, resolve }
}

/**
 * @jest-status compliant
 * @jest-reason Submits a real form, with the resolver of the page, to the mocked mutation.
 */
describe('submitProjectsSection', () => {
  // The submitted values share their objects with the form: a change made during the request must reach the same
  // objects as in the page. Reading isDirty during the render subscribes to it, like the save button.
  const renderForm = (savedValues: { current: ProjectsSectionFormValues }) =>
    renderHook(() => {
      const form = useForm<ProjectsSectionFormValues>({
        defaultValues: savedValues.current,
        resolver: yupResolver(getProjectsSectionSchema(intl, locales, 'FR_FR', savedValues)),
      })

      return { form, isDirty: form.formState.isDirty }
    }).result

  const startSubmit = (
    result: ReturnType<typeof renderForm>,
    savedValues: { current: ProjectsSectionFormValues },
  ): Promise<void> => {
    let submitting: Promise<void> = Promise.resolve()
    act(() => {
      submitting = result.current.form.handleSubmit(async values => {
        await submitProjectsSection(result.current.form, savedValues, values, locales)
      })()
    })

    return submitting
  }

  // Resolves with the error code of the save, once it is done
  const submit = async (
    result: ReturnType<typeof renderForm>,
    savedValues: { current: ProjectsSectionFormValues },
  ): Promise<string | null> => {
    let errorCode: string | null = null
    await act(async () => {
      await result.current.form.handleSubmit(async values => {
        errorCode = await submitProjectsSection(result.current.form, savedValues, values, locales)
      })()
    })

    return errorCode
  }

  beforeEach(() => updateSection.mockResolvedValue(SUCCESS))

  it('keeps sending the saved number of projects over successive saves of chosen projects', async () => {
    const savedValues = { current: getValues() }
    const result = renderForm(savedValues)
    // Typed with the most recent projects, then hidden by choosing the projects
    act(() => {
      result.current.form.setValue('nbObjects', 10, { shouldDirty: true })
      result.current.form.setValue('displayMode', { labels: ['CUSTOM'] }, { shouldDirty: true })
    })

    await submit(result, savedValues)

    expect(updateSection.mock.calls[0][0].input.nbObjects).toBe(3)
    expect(savedValues.current.nbObjects).toBe(3)
    expect(result.current.form.getValues('nbObjects')).toBe(3)
    expect(result.current.isDirty).toBe(false)

    act(() => result.current.form.setValue('FR_FR-title', 'Nos projets', { shouldDirty: true }))
    await submit(result, savedValues)

    expect(updateSection.mock.calls[1][0].input).toMatchObject({
      displayMode: 'CUSTOM',
      nbObjects: 3,
      translations: [{ locale: 'fr-FR', title: 'Nos projets', teaser: '' }],
    })
  })

  it('saves the position alone while an unchanged translation breaks the subtitle limit', async () => {
    const savedValues = { current: getValues({ 'EN_GB-teaser': 'a'.repeat(TEASER_MAX_LENGTH + 1) }) }
    const result = renderForm(savedValues)
    act(() => result.current.form.setValue('position', 2, { shouldDirty: true }))

    await submit(result, savedValues)

    expect(updateSection).toHaveBeenCalledTimes(1)
    expect(updateSection.mock.calls[0][0].input).toMatchObject({ position: 2, translations: [] })
  })

  it('keeps the input typed during the request, still to be saved', async () => {
    const savedValues = { current: getValues() }
    const result = renderForm(savedValues)
    const save = getDeferred<Response>()
    updateSection.mockReturnValue(save.promise)
    act(() => result.current.form.setValue('FR_FR-title', 'Nos projets', { shouldDirty: true }))

    const submitting = startSubmit(result, savedValues)
    await waitFor(() => expect(updateSection).toHaveBeenCalled())
    act(() => result.current.form.setValue('FR_FR-title', 'Nos projets récents', { shouldDirty: true }))
    await act(async () => {
      save.resolve(SUCCESS)
      await submitting
    })

    expect(updateSection.mock.calls[0][0].input.translations).toEqual([
      { locale: 'fr-FR', title: 'Nos projets', teaser: '' },
    ])
    expect(savedValues.current['FR_FR-title']).toBe('Nos projets')
    expect(result.current.form.getValues('FR_FR-title')).toBe('Nos projets récents')
    expect(result.current.isDirty).toBe(true)
  })

  it('leaves the form as it is when the mutation returns an error code', async () => {
    updateSection.mockResolvedValue({
      updateHomePageProjectsSectionConfiguration: { errorCode: 'TOO_MANY_PROJECTS' },
    } as unknown as Response)
    const savedValues = { current: getValues() }
    const result = renderForm(savedValues)
    act(() => result.current.form.setValue('position', 2, { shouldDirty: true }))

    expect(await submit(result, savedValues)).toBe('TOO_MANY_PROJECTS')
    expect(savedValues.current.position).toBe(1)
    expect(result.current.isDirty).toBe(true)
  })
})
