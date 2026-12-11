import { describe, expect, it } from 'vitest'
import { mockApi } from '../../../test/render'
import { geocodeApi } from './geocodeApi'

describe('geocode api', () => {
  it('sends the search text and returns the results with their status', async () => {
    const requests = mockApi([
      { url: '/geocode', body: { data: [{ display_name: 'حلب', latitude: 36.2021, longitude: 37.1343 }], meta: { status: 'ok' } } },
    ])

    const found = await geocodeApi.search('حلب')

    expect(requests[0].params).toEqual({ q: 'حلب' })
    expect(found).toEqual({ results: [{ display_name: 'حلب', latitude: 36.2021, longitude: 37.1343 }], status: 'ok' })
  })
})
