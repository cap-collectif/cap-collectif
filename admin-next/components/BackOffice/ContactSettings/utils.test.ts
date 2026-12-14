import { Jodit } from 'jodit-react'
import { isPrefilledText } from './utils'

// Characters that the HTML serialization escapes or keeps as they are
const PREFILLED_TEXT = 'By clicking "send", your data & message are processed. L\'outil « Captcha » protects the form.'
const ESCAPED_TEXT =
  'By clicking "send", your data &amp; message are processed. L\'outil « Captcha » protects the form.'

/**
 * @jest-status compliant
 * @jest-reason Compares a rich text value with its prefilled text, as Jodit returns it without any input.
 */
describe('Prefilled text of a rich text field', () => {
  it('recognizes the prefilled text once Jodit has displayed it', () => {
    const textarea = document.createElement('textarea')
    document.body.appendChild(textarea)
    const editor = Jodit.make(textarea)
    try {
      editor.value = PREFILLED_TEXT
      expect(editor.value).toBe(`<p>${ESCAPED_TEXT}</p>`)
      expect(isPrefilledText(editor.value, PREFILLED_TEXT)).toBe(true)
    } finally {
      editor.destruct()
      textarea.remove()
    }
  })

  it('recognizes the prefilled text before Jodit displays it', () => {
    expect(isPrefilledText(PREFILLED_TEXT, PREFILLED_TEXT)).toBe(true)
  })

  it.each([
    ['an edited text', '<p>By clicking "send", your data are processed.</p>'],
    ['a formatting change', `<p><strong>${ESCAPED_TEXT}</strong></p>`],
    ['an added paragraph', `<p>${ESCAPED_TEXT}</p><p>Another paragraph</p>`],
    ['an empty content', '<p><br></p>'],
  ])('does not take %s for the prefilled text', (_, value) => {
    expect(isPrefilledText(value, PREFILLED_TEXT)).toBe(false)
  })
})
