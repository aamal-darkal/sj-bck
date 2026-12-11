import { describe, expect, it } from 'vitest'
import { isInsideSyria, pointFromStrings, pointToStrings, roundPoint } from './syria'

describe('syria bounds', () => {
  it('accepts points inside and on the edge', () => {
    expect(isInsideSyria({ latitude: 33.5113, longitude: 36.3066 })).toBe(true)
    expect(isInsideSyria({ latitude: 32, longitude: 42.5 })).toBe(true)
  })

  it('refuses points outside', () => {
    expect(isInsideSyria({ latitude: 30.0444, longitude: 31.2357 })).toBe(false)
    expect(isInsideSyria({ latitude: 33.5, longitude: 43 })).toBe(false)
  })

  it('converts a point to and from form strings', () => {
    expect(pointFromStrings('33.51139', '36.30667')).toEqual({ latitude: 33.51139, longitude: 36.30667 })
    expect(pointFromStrings('', '36.3')).toBeNull()
    expect(pointToStrings({ latitude: 33.51139, longitude: 36.30667 })).toEqual({ latitude: '33.51139', longitude: '36.30667' })
    expect(pointToStrings(null)).toEqual({ latitude: '', longitude: '' })
  })

  it('rounds to five decimals', () => {
    expect(roundPoint({ latitude: 33.511388899, longitude: 36.30666678 })).toEqual({ latitude: 33.51139, longitude: 36.30667 })
  })
})
