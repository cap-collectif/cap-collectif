/* eslint-env jest */
// Simulates nuqs at its boundary for the Jest suites, which do not load this ES module:
// each value comes from the current URL, or from the parser default when the URL does not have it.
// Usage: jest.mock('nuqs', () => jest.requireActual('tests/nuqsUrlMock').nuqsUrlMock)

type Parser = { defaultValue?: unknown }

const readSearchParam = (name: string) => new URLSearchParams(window.location.search).get(name)

export const nuqsUrlMock = {
  parseAsInteger: {},
  parseAsString: { withDefault: (defaultValue: unknown): Parser => ({ defaultValue }) },
  useQueryState: (name: string, options?: Parser) => [
    readSearchParam(name) ?? options?.defaultValue ?? null,
    jest.fn(),
  ],
  useQueryStates: (parsers: Record<string, Parser>) => [
    Object.fromEntries(
      Object.entries(parsers).map(([name, parser]) => [name, readSearchParam(name) ?? parser?.defaultValue ?? null]),
    ),
    jest.fn(),
  ],
}
