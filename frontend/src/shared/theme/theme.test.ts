import { describe, expect, it } from 'vitest'
import { applyTheme, resolveTheme } from './theme'

describe('theme', () => {
  it('uses the configured theme when it exists', () => {
    expect(resolveTheme('b')).toBe('b')
  })

  it('falls back to theme a for a missing or unknown value', () => {
    expect(resolveTheme(undefined)).toBe('a')
    expect(resolveTheme('dark')).toBe('a')
  })

  it('applies the theme to the root element', () => {
    applyTheme('b')

    expect(document.documentElement.dataset.theme).toBe('b')
  })
})
