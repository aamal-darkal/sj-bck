import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ServiceTemplate } from '../../templates/types'
import { ProviderDashboardPage } from './ProviderDashboardPage'

const routes = [{ path: '/provider', element: <ProviderDashboardPage /> }]

const auth = makeAuth({
  user: makeUser({
    role: 'provider',
    provider: {
      id: 5,
      main_category_id: 1,
      business_name: 'فندق الياسمين',
      description: '',
      account_status: 'approved',
      review_note: null,
    },
  }),
})

const room: ServiceTemplate = {
  id: 1,
  category_id: 1,
  sub_category_id: null,
  sub_category_name: null,
  name: 'غرفة فندقية',
  description: 'تُحجز بالليلة.',
  requires_location: true,
  fields: [
    {
      id: 10,
      field_key: 'room_type',
      label: 'نوع الغرفة',
      description: null,
      data_type: 'select',
      is_required: true,
      options: ['مفردة', 'مزدوجة'],
      sort_order: 0,
    },
    {
      id: 11,
      field_key: 'amenities',
      label: 'المرافق',
      description: null,
      data_type: 'text',
      is_required: false,
      options: null,
      sort_order: 1,
    },
  ],
}

describe('provider dashboard', () => {
  it('shows the available templates with their fields', async () => {
    mockApi([{ url: '/provider/service-templates', body: { data: [room, { ...room, id: 2, name: 'جناح تراثي', sub_category_name: 'فندق تراثي', fields: [] }] } }])
    renderRoutes(routes, { path: '/provider', auth })

    expect(screen.getByRole('heading', { name: 'فندق الياسمين' })).toBeInTheDocument()
    const fields = await screen.findByRole('list', { name: 'حقول غرفة فندقية' })
    const roomType = within(fields).getByText('نوع الغرفة').closest('li')!

    expect(within(roomType).getByText('إلزامي')).toBeInTheDocument()
    expect(within(roomType).getByText(/مفردة، مزدوجة/)).toBeInTheDocument()
    expect(within(within(fields).getByText('المرافق').closest('li')!).queryByText('إلزامي')).not.toBeInTheDocument()
    expect(screen.getByText('فندق تراثي')).toBeInTheDocument()
  })

  it('says when there are no templates for the category', async () => {
    mockApi([{ url: '/provider/service-templates', body: { data: [] } }])
    renderRoutes(routes, { path: '/provider', auth })

    expect(await screen.findByText('لا توجد قوالب خدمات لتصنيفك بعد.')).toBeInTheDocument()
  })
})
