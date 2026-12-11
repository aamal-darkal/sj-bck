import { describe, expect, it } from 'vitest'
import { isInsideSyria, roundPoint } from './syria'

describe('syria bounds', () => {
  it('accepts points inside and on the edge', () => {
    expect(isInsideSyria({ latitude: 33.5113, longitude: 36.3066 })).toBe(true)
    expect(isInsideSyria({ latitude: 32, longitude: 42.5 })).toBe(true)
  })

  it('refuses points outside', () => {
    expect(isInsideSyria({ latitude: 30.0444, longitude: 31.2357 })).toBe(false)
    expect(isInsideSyria({ latitude: 33.5, longitude: 43 })).toBe(false)
  })

  it('rounds to five decimals', () => {
    expect(roundPoint({ latitude: 33.511388899, longitude: 36.30666678 })).toEqual({ latitude: 33.51139, longitude: 36.30667 })
  })
})
