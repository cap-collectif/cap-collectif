import React from 'react'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { FormProvider, useForm } from 'react-hook-form'
import MockProviders from 'tests/testUtils'
import QuestionField from './QuestionField'

jest.mock('components/BackOffice/Form/TextEditor/TextEditor', () => () => null)

const QuestionForm = ({ type, isPrivate = false }: { type: string; isPrivate?: boolean }) => {
  const form = useForm({ defaultValues: { answer: '' } })
  return (
    <FormProvider {...form}>
      <form noValidate onSubmit={form.handleSubmit(() => {})}>
        <QuestionField
          question={{
            id: 'question1',
            title: 'Question',
            type,
            required: true,
            private: isPrivate,
            helpText: 'Question help',
          }}
          id="proposal-form-responses0"
          name="answer"
          control={form.control}
          defaultLocale="fr-FR"
        />
        <button type="submit">Submit</button>
      </form>
    </FormProvider>
  )
}

test.each(['text', 'select'])('matches legacy label and help IDs for a %s question', async type => {
  const { container } = render(
    <MockProviders>
      <QuestionForm type={type} />
    </MockProviders>,
  )

  expect(screen.getByText('Question').closest('label')?.id).toBe(
    type === 'select' ? 'label-select-proposal-form-responses0' : 'label-proposal-form-responses0',
  )
  expect(screen.getByText('Question help').id).toBe(type === 'select' ? '' : 'proposal-form-responses0-help')
  expect(container.querySelector('[id="proposal-form-responses0"]')).not.toBeNull()

  fireEvent.click(screen.getByRole('button', { name: 'Submit' }))
  const error = await screen.findByText('fill-field')
  expect(error.id).toBe(type === 'select' ? 'answer-error' : 'proposal-form-responses0-error')
})

test.each(['text', 'select'])('tells under the label of a private %s question who can see the answer', type => {
  render(
    <MockProviders>
      <QuestionForm type={type} isPrivate />
    </MockProviders>,
  )

  const mention = screen.getByText('global.private')
  expect(mention.id).toBe('proposal-form-responses0-private')
  // Between the label and the help text
  const label = screen.getByText('Question').closest('label')!
  expect(label.compareDocumentPosition(mention) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy()
  expect(
    mention.compareDocumentPosition(screen.getByText('Question help')) & Node.DOCUMENT_POSITION_FOLLOWING,
  ).toBeTruthy()
})

test('does not show the private mention for a public question', () => {
  render(
    <MockProviders>
      <QuestionForm type="text" />
    </MockProviders>,
  )

  expect(screen.queryByText('global.private')).toBeNull()
})

test('sends the question context with each attachment upload', async () => {
  const originalFetch = global.fetch
  const fetch = jest.fn().mockResolvedValue({
    json: async () => ({
      id: 'uploaded-file',
      name: 'document.pdf',
      url: '/media/document.pdf',
      type: 'application/pdf',
    }),
  })
  global.fetch = fetch
  try {
    const { container } = render(
      <MockProviders>
        <QuestionForm type="medias" />
      </MockProviders>,
    )
    const files = [
      new File(['first'], 'first.pdf', { type: 'application/pdf' }),
      new File(['second'], 'second.pdf', { type: 'application/pdf' }),
    ]
    fireEvent.change(container.querySelector('input[type="file"]')!, { target: { files } })
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(2))
    files.forEach((file, index) => {
      const body = fetch.mock.calls[index][1].body as FormData
      expect(body.get('questionId')).toBe('question1')
      expect(body.get('file')).toBe(file)
    })
  } finally {
    global.fetch = originalFetch
  }
})
