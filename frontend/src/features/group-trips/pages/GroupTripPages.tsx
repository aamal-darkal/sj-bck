import { useState, type SyntheticEvent } from 'react'
import { Link, useParams } from 'react-router'
import { Alert, Button, Card, Page, Pagination, QueryState, SelectField, Stack, Table, TextField, type Column } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { ComplaintSection } from '../../complaints/components/ComplaintSection'
import { GroupTripStatusBadge } from '../components/GroupTripStatusBadge'
import { RegistrationPanel } from '../components/RegistrationPanel'
import { useGroupTrip, useGroupTrips, useMyRegistrations } from '../hooks/useGroupTrips'
import type { GroupTrip, GroupTripFilters, GroupTripRegistration } from '../types'
import styles from './GroupTripPages.module.css'

const statusOptions = [
  { value: 'open', label: 'التسجيل مفتوح' },
  { value: 'full', label: 'مكتملة' },
  { value: 'closed', label: 'التسجيل مغلق' },
]

function FiltersForm({ filters, onApply }: { filters: GroupTripFilters; onApply: (filters: GroupTripFilters) => void }) {
  const [draft, setDraft] = useState(filters)

  const submit = (event: SyntheticEvent) => {
    event.preventDefault()
    onApply(draft)
  }

  return (
    <form onSubmit={submit} aria-label="تصفية الرحلات">
      <Stack direction="row" gap={3} align="end">
        <TextField label="بحث" value={draft.search} onChange={(event) => setDraft({ ...draft, search: event.target.value })} />
        <SelectField
          label="الحالة"
          placeholder="كل الحالات"
          options={statusOptions}
          value={draft.status}
          onChange={(event) => setDraft({ ...draft, status: event.target.value as GroupTripFilters['status'] })}
        />
        <TextField label="من تاريخ" type="date" value={draft.from} onChange={(event) => setDraft({ ...draft, from: event.target.value })} />
        <TextField label="إلى تاريخ" type="date" min={draft.from || undefined} value={draft.to} onChange={(event) => setDraft({ ...draft, to: event.target.value })} />
        <Button type="submit">تطبيق</Button>
      </Stack>
    </form>
  )
}

export function GroupTripsPage() {
  const { query, filters, applyFilters, goToPage } = useGroupTrips()
  const trips = query.data?.data ?? []

  const columns: Column<GroupTrip>[] = [
    { header: 'الرحلة', cell: (trip) => <Link to={String(trip.id)}>{trip.title}</Link> },
    { header: 'المكتب', cell: (trip) => trip.provider?.business_name },
    { header: 'التاريخ', cell: (trip) => `${trip.start_date} → ${trip.end_date}` },
    { header: 'السعر للشخص', cell: (trip) => `${trip.price} $` },
    { header: 'المقاعد المتبقية', cell: (trip) => trip.seats_left },
    { header: 'الحالة', cell: (trip) => <GroupTripStatusBadge status={trip.status} /> },
  ]

  return (
    <Page title="الرحلات الجماعية">
      <Stack>
        <FiltersForm filters={filters} onApply={applyFilters} />
        <QueryState isPending={query.isPending} error={query.error} isEmpty={trips.length === 0} emptyMessage="لا توجد رحلات جماعية مطابقة.">
          <Table columns={columns} rows={trips} rowKey={(trip) => trip.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

export function GroupTripPage() {
  const { user } = useAuth()
  const trip = useGroupTrip(Number(useParams().tripId))
  const data = trip.data

  return (
    <Page title={data?.title ?? 'رحلة جماعية'} actions={<Link to="/group-trips">كل الرحلات</Link>}>
      <QueryState isPending={trip.isPending} error={trip.error}>
        {data && (
          <Stack>
            {data.status === 'cancelled' && <Alert tone="danger">ألغى المكتب هذه الرحلة. السبب: {data.cancellation_reason}</Alert>}
            <Card>
              <Stack gap={3}>
                <GroupTripStatusBadge status={data.status} />
                <p>المكتب: {data.provider?.business_name}</p>
                <p>
                  التاريخ: {data.start_date} → {data.end_date}
                </p>
                <p>السعر للشخص: {data.price} $ (بالدولار، بلا دفع عبر المنصة)</p>
                <p>
                  المقاعد: {data.seats_left} متبقية من {data.capacity}
                </p>
                <h2>البرنامج</h2>
                <p className={styles.program}>{data.program}</p>
              </Stack>
            </Card>
            {user?.role === 'tourist' && <RegistrationPanel trip={data} />}
            {data.provider && <ComplaintSection provider={{ id: data.provider.id, name: data.provider.business_name }} />}
            {!user && (
              <Alert>
                <Link to="/login">سجّل الدخول</Link> للتسجيل في هذه الرحلة.
              </Alert>
            )}
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}

export function MyGroupTripsPage() {
  const query = useMyRegistrations()
  const registrations = query.data ?? []

  const columns: Column<GroupTripRegistration>[] = [
    { header: 'الرحلة', cell: (registration) => <Link to={`/group-trips/${registration.trip_id}`}>{registration.trip?.title}</Link> },
    { header: 'التاريخ', cell: (registration) => `${registration.trip?.start_date} → ${registration.trip?.end_date}` },
    { header: 'الأشخاص', cell: (registration) => registration.persons },
    { header: 'الإجمالي', cell: (registration) => `${registration.total_price} $` },
    { header: 'حالة الرحلة', cell: (registration) => registration.trip && <GroupTripStatusBadge status={registration.trip.status} /> },
  ]

  return (
    <Page title="رحلاتي الجماعية">
      <QueryState isPending={query.isPending} error={query.error} isEmpty={registrations.length === 0} emptyMessage="لم تسجّل في أي رحلة جماعية بعد.">
        <Table columns={columns} rows={registrations} rowKey={(registration) => registration.id} />
      </QueryState>
    </Page>
  )
}
