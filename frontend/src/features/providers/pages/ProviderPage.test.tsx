import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { mockApi, renderRoutes } from '../../../test/render'
import { ProviderPage } from './ProviderPage'

const service = { id: 7, name: 'فطور شامي', template_name: 'وجبة', governorate_name: 'دمشق', price: '6.00', pricing_unit: 'per_person', estimated_duration_minutes: 60, avg_rating: null, ratings_count: 0 }

const provider = {
  id: 5,
  business_name: 'مطعم ليوان الشام',
  description: 'أطباق دمشقية.',
  main_image_url: null,
  category_name: 'مطعم',
  governorate_name: 'دمشق',
  avg_rating: '4.25',
  ratings_count: 4,
  services_count: 2,
  details: { id: 5, business_name: 'مطعم ليوان الشام', main_image_url: null, contacts: [{ type: 'phone', value: '+963 11 123 4567' }], working_hours: [], images: [] },
  services: [service, { ...service, id: 8, name: 'كبة', governorate_name: 'حلب' }],
}

describe('provider page', () => {
  it('lists the services of the provider, each opening its own page', async () => {
    mockApi([{ url: '/providers/5', body: { data: provider } }])
    renderRoutes([{ path: '/providers/:providerId', element: <ProviderPage /> }], { path: '/providers/5' })

    expect(await screen.findByRole('heading', { name: 'مطعم ليوان الشام' })).toBeInTheDocument()
    const services = within(screen.getByRole('region', { name: 'الخدمات' }))
    expect(services.getByRole('link', { name: 'فطور شامي' })).toHaveAttribute('href', '/services/7')
    expect(services.getByRole('link', { name: 'فطور شامي' }).closest('li')).toHaveTextContent('6 $ للشخص')
    expect(services.getByRole('link', { name: 'فطور شامي' }).closest('li')).not.toHaveTextContent('دمشق')
    expect(services.getByRole('link', { name: 'كبة' }).closest('li')).toHaveTextContent('حلب')
    expect(screen.getByRole('link', { name: '+963 11 123 4567' })).toBeInTheDocument()
  })

  it('says when the provider cannot be found', async () => {
    mockApi([{ url: '/providers/5', status: 404, body: { message: 'غير موجود' } }])
    renderRoutes([{ path: '/providers/:providerId', element: <ProviderPage /> }], { path: '/providers/5' })

    expect(await screen.findByRole('alert')).toBeInTheDocument()
  })
})
