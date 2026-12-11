/// <reference types="node" />
import { describe, expect, it } from 'vitest'
import { readFileSync } from 'node:fs'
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

  it('neither forces a body width nor hides sideways overflow', () => {
    const baseCss = readFileSync('src/shared/theme/base.css', 'utf8')
    const body = /^body\s*\{[^}]*\}/m.exec(baseCss)?.[0]

    expect(body).toContain('margin: 0')
    expect(body).not.toMatch(/min-width|overflow-x/)
  })

  it('breaks words too long for the screen, such as email addresses', () => {
    const baseCss = readFileSync('src/shared/theme/base.css', 'utf8')

    expect(/^body\s*\{[^}]*\}/m.exec(baseCss)?.[0]).toContain('overflow-wrap: break-word')
  })
})
