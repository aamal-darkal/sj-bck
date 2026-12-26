import { useState, type SyntheticEvent } from 'react'
import { Link, useParams } from 'react-router'
import { Alert, Badge, Button, Card, LinkButton, Page, Pagination, QueryState, SelectField, Stack, Table, TextField, type Column } from '../../../shared/ui'
import { useAuth } from '../../auth/hooks/AuthContext'
import { ComplaintSection } from '../../complaints/components/ComplaintSection'
import { GroupTripStatusBadge } from '../components/GroupTripStatusBadge'
import { RegistrationPanel } from '../components/RegistrationPanel'
import { SeatsBar } from '../components/SeatsBar'
import { TripGallery } from '../components/TripGallery'
import { useGroupTrip, useGroupTrips, useMyRegistrations } from '../hooks/useGroupTrips'
import { splitByDate } from '../myTrips'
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

function TripCard({ trip }: { trip: GroupTrip }) {
  return (
    <article className={styles.tripCard}>
      <div className={styles.banner}>
        {trip.images?.[0] && <img src={trip.images[0].url} alt="" className={styles.cover} loading="lazy" />}
        <GroupTripStatusBadge status={trip.status} />
      </div>
      <h2>
        <Link to={String(trip.id)}>{trip.title}</Link>
      </h2>
      <p className={styles.meta}>
        {trip.provider?.business_name} · {trip.start_date} → {trip.end_date}
      </p>
      <div className={styles.meta}>
        <SeatsBar trip={trip} />
      </div>
      <p className={styles.price}>{trip.price} $ للشخص</p>
    </article>
  )
}

export function GroupTripsPage() {
  const { query, filters, applyFilters, goToPage } = useGroupTrips()
  const trips = query.data?.data ?? []

  return (
    <Page title="الرحلات الجماعية" info="رحلات منظَّمة من مكاتب سياحية معتمدة.">
      <Stack>
        <Card compact>
          <FiltersForm filters={filters} onApply={applyFilters} />
        </Card>
        <QueryState isPending={query.isPending} error={query.error} isEmpty={trips.length === 0} emptyMessage="لا توجد رحلات جماعية مطابقة.">
          <div className={styles.grid}>
            {trips.map((trip) => (
              <TripCard key={trip.id} trip={trip} />
            ))}
          </div>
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
    <Page title={data?.title ?? 'رحلة جماعية'} actions={<LinkButton to="/group-trips" variant="secondary">كل الرحلات</LinkButton>}>
      <QueryState isPending={trip.isPending} error={trip.error}>
        {data && (
          <div className={styles.detail}>
            <div className={styles.detailMain}>
              {data.images?.length ? <TripGallery images={data.images} title={data.title} /> : <div className={styles.hero} aria-hidden="true" />}
              {data.status === 'cancelled' && <Alert tone="danger">ألغى المكتب هذه الرحلة. السبب: {data.cancellation_reason}</Alert>}
              <Card>
                <Stack gap={3}>
                  <GroupTripStatusBadge status={data.status} />
                  <p>المكتب: {data.provider?.business_name}</p>
                  <p>
                    التاريخ: {data.start_date} → {data.end_date}
                  </p>
                  <h2>البرنامج</h2>
                  <p className={styles.program}>{data.program}</p>
                </Stack>
              </Card>
              {data.provider && <ComplaintSection provider={{ id: data.provider.id, name: data.provider.business_name }} />}
            </div>
            <aside className={styles.detailSide}>
              <Card>
                <Stack gap={3}>
                  <p className={styles.price}>{data.price} $ للشخص</p>
                  <SeatsBar trip={data} />
                </Stack>
              </Card>
              {user?.role === 'tourist' && <RegistrationPanel trip={data} />}
              {!user && (
                <Alert>
                  <Link to="/login">سجّل الدخول</Link> للتسجيل في هذه الرحلة.
                </Alert>
              )}
            </aside>
          </div>
        )}
      </QueryState>
    </Page>
  )
}

function MyTripBadge({ trip, past }: { trip: GroupTrip; past: boolean }) {
  if (trip.status === 'cancelled') {
    return <GroupTripStatusBadge status="cancelled" />
  }

  if (past) {
    return <Badge>منتهية</Badge>
  }

  return trip.has_started ? <Badge tone="success">جارية الآن</Badge> : <GroupTripStatusBadge status={trip.status} />
}

function MyTripsTable({ registrations, past = false }: { registrations: GroupTripRegistration[]; past?: boolean }) {
  const columns: Column<GroupTripRegistration>[] = [
    { header: 'الرحلة', cell: (registration) => <Link to={`/group-trips/${registration.trip_id}`}>{registration.trip?.title}</Link> },
    { header: 'التاريخ', cell: (registration) => `${registration.trip?.start_date} → ${registration.trip?.end_date}` },
    { header: 'الأشخاص', cell: (registration) => registration.persons },
    { header: 'الإجمالي', cell: (registration) => `${registration.total_price} $` },
    { header: 'حالة الرحلة', cell: (registration) => registration.trip && <MyTripBadge trip={registration.trip} past={past} /> },
  ]

  return (
    <div className={past ? styles.past : undefined}>
      <Table columns={columns} rows={registrations} rowKey={(registration) => registration.id} />
    </div>
  )
}

export function MyGroupTripsPage() {
  const query = useMyRegistrations()
  const registrations = query.data ?? []
  const { upcoming, past } = splitByDate(registrations)

  return (
    <Page title="رحلاتي الجماعية" info="الرحلات التي سجّلت فيها.">
      <QueryState isPending={query.isPending} error={query.error} isEmpty={registrations.length === 0} emptyMessage="لم تسجّل في أي رحلة جماعية بعد.">
        <Stack gap={5}>
          <Stack gap={3}>
            <h2>الرحلات القادمة</h2>
            {upcoming.length > 0 ? <MyTripsTable registrations={upcoming} /> : <p>لا توجد رحلات قادمة.</p>}
          </Stack>
          {past.length > 0 && (
            <Stack gap={3}>
              <h2>الرحلات السابقة</h2>
              <MyTripsTable registrations={past} past />
            </Stack>
          )}
        </Stack>
      </QueryState>
    </Page>
  )
}
