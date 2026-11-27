import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ProviderService, ServicePeriod } from '../types'
import { PeriodsSection } from './PeriodsSection'

const weekly: ServicePeriod = {
  id: 1,
  kind: 'commitment',
  day_of_week: 1,
  start_date: null,
  end_date: null,
  start_time: '09:00',
  end_time: '11:00',
  note: 'موعد متاح',
}

const holiday: ServicePeriod = {
  id: 2,
  kind: 'free',
  day_of_week: 6,
  start_date: '2027-09-19',
  end_date: '2028-06-15',
  start_time: '00:00',
  end_time: '23:59',
  note: null,
}

const service = { id: 9, periods: [weekly, holiday] } as ProviderService

function renderSection() {
  return renderRoutes([{ path: '/', element: <PeriodsSection service={service} /> }], {
    auth: makeAuth({ user: makeUser({ role: 'provider' }) }),
  })
}

afterEach(() => {
  vi.restoreAllMocks()
})

describe('service periods', () => {
  it('describes weekly and dated periods with Arabic weekday names', () => {
    renderSection()

    const rows = screen.getAllByRole('row')
    expect(within(rows[1]).getByText('كل الأحد')).toBeInTheDocument()
    expect(within(rows[2]).getByText('كل الجمعة، من 2027-09-19 إلى 2028-06-15')).toBeInTheDocument()
  })

  it('adds a weekly period', async () => {
    const requests = mockApi([{ method: 'POST', url: '/provider/services/9/periods', status: 201, body: { data: weekly } }])
    renderSection()

    await userEvent.selectOptions(screen.getByLabelText('اليوم'), '2')
    await userEvent.type(screen.getByLabelText('من الساعة'), '13:00')
    await userEvent.type(screen.getByLabelText('إلى الساعة'), '15:00')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    await waitFor(() =>
      expect(requests[0].data).toEqual({
        kind: 'commitment',
        day_of_week: 2,
        start_date: null,
        end_date: null,
        start_time: '13:00',
        end_time: '15:00',
        note: null,
      }),
    )
  })

  it('shows only the inputs of the chosen schedule and checks the dates and times', async () => {
    const requests = mockApi([])
    renderSection()

    await userEvent.selectOptions(screen.getByLabelText('التكرار'), 'dated')
    expect(screen.queryByLabelText('اليوم')).not.toBeInTheDocument()

    await userEvent.type(screen.getByLabelText('من تاريخ'), '2027-02-10')
    await userEvent.type(screen.getByLabelText('إلى تاريخ'), '2027-02-01')
    await userEvent.type(screen.getByLabelText('من الساعة'), '15:00')
    await userEvent.type(screen.getByLabelText('إلى الساعة'), '13:00')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByText('يجب ألا يسبق تاريخ النهاية تاريخ البداية.')).toBeInTheDocument()
    expect(screen.getByText('يجب أن يكون وقت النهاية بعد وقت البداية.')).toBeInTheDocument()
    expect(requests).toHaveLength(0)
  })

  it('shows the server overlap error on the start time', async () => {
    mockApi([
      {
        method: 'POST',
        url: '/provider/services/9/periods',
        status: 422,
        body: { errors: { start_time: ['تتداخل هذه الفترة مع فترة أخرى من النوع نفسه لهذه الخدمة.'] } },
      },
    ])
    renderSection()

    await userEvent.selectOptions(screen.getByLabelText('اليوم'), '1')
    await userEvent.type(screen.getByLabelText('من الساعة'), '10:00')
    await userEvent.type(screen.getByLabelText('إلى الساعة'), '12:00')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByText('تتداخل هذه الفترة مع فترة أخرى من النوع نفسه لهذه الخدمة.')).toBeInTheDocument()
    expect(screen.getByLabelText('من الساعة')).toHaveAttribute('aria-invalid', 'true')
  })

  it('edits a weekly-in-range period with its values filled in', async () => {
    const requests = mockApi([{ method: 'PUT', url: '/provider/periods/2', body: { data: holiday } }])
    renderSection()

    await userEvent.click(within(screen.getAllByRole('row')[2]).getByRole('button', { name: 'تعديل' }))

    expect(screen.getByLabelText('التكرار')).toHaveValue('weekly_dated')
    expect(screen.getByLabelText('اليوم')).toHaveValue('6')
    expect(screen.getByLabelText('من تاريخ')).toHaveValue('2027-09-19')

    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    await waitFor(() => expect(requests[0]?.data).toMatchObject({ kind: 'free', day_of_week: 6, start_date: '2027-09-19', end_date: '2028-06-15' }))
  })

  it('deletes a period after confirmation', async () => {
    vi.spyOn(window, 'confirm').mockReturnValue(true)
    const requests = mockApi([{ method: 'DELETE', url: '/provider/periods/1', status: 204 }])
    renderSection()

    await userEvent.click(within(screen.getAllByRole('row')[1]).getByRole('button', { name: 'حذف' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
  })
})
