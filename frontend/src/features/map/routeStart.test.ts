import { describe, expect, it } from 'vitest'
import type { Plan, PlanItem } from '../plans/types'
import { routeStartOf } from './routeStart'

const item = (overrides: Partial<PlanItem>): PlanItem => ({
  id: 1,
  item_type: 'place',
  day_no: 1,
  end_day_no: null,
  sort_order: 0,
  start_time: '10:00',
  end_time: '11:00',
  place: null,
  service: null,
  distance_km_from_prev: null,
  transport_cost: null,
  item_cost: null,
  ...overrides,
})

const plan = (overrides: Partial<Plan>): Plan => ({ id: 1, start_latitude: null, start_longitude: null, items: [], ...overrides }) as Plan

describe('route start of a plan', () => {
  it('prefers the start point of the plan', () => {
    const start = routeStartOf(plan({ start_latitude: '33.5138000', start_longitude: '36.2765000', items: [item({ place: { id: 1, name: 'قلعة', latitude: '33.5', longitude: '36.3' } })] }))

    expect(start).toEqual({ point: { latitude: 33.5138, longitude: 36.2765 }, label: 'نقطة بداية الخطة' })
  })

  it('otherwise takes the first located item by day and time, places or services', () => {
    const start = routeStartOf(
      plan({
        items: [
          item({ id: 1, day_no: 2, start_time: '08:00', place: { id: 1, name: 'اليوم الثاني', latitude: '34', longitude: '37' } }),
          item({ id: 2, day_no: 1, start_time: '12:00', place: { id: 2, name: 'ظهراً', latitude: '33.6', longitude: '36.4' } }),
          item({ id: 3, day_no: 1, start_time: '09:00', item_type: 'service', service: { id: 4, name: 'فندق', provider_name: null, latitude: '33.52', longitude: '36.31', pricing_unit: 'x', price: '1' } }),
        ],
      }),
    )

    expect(start).toEqual({ point: { latitude: 33.52, longitude: 36.31 }, label: 'أول عنصر في الخطة: فندق' })
  })

  it('skips items without coordinates and returns null when none has any', () => {
    const unlocated = item({ id: 1, start_time: '08:00', item_type: 'service', service: { id: 4, name: 'بلا موقع', provider_name: null, latitude: null, longitude: null, pricing_unit: 'x', price: '1' } })
    const located = item({ id: 2, start_time: '09:00', place: { id: 2, name: 'مكان', latitude: '33.6', longitude: '36.4' } })

    expect(routeStartOf(plan({ items: [unlocated, located] }))?.label).toBe('أول عنصر في الخطة: مكان')
    expect(routeStartOf(plan({ items: [unlocated, item({ id: 3, item_type: 'free_time' })] }))).toBeNull()
    expect(routeStartOf(plan({ items: [] }))).toBeNull()
  })
})
