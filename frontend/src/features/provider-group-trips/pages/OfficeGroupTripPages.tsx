import { Link, useNavigate, useParams } from 'react-router'
import { Alert, Card, LinkButton, Page, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import { GroupTripStatusBadge } from '../../group-trips/components/GroupTripStatusBadge'
import type { GroupTrip } from '../../group-trips/types'
import { GroupTripForm } from '../components/GroupTripForm'
import { TripActions } from '../components/TripActions'
import { TripBookings } from '../components/TripBookings'
import { TripImages } from '../components/TripImages'
import { TripRegistrants } from '../components/TripRegistrants'
import { useOfficeTrip, useOfficeTrips } from '../hooks/useOfficeGroupTrips'

const backLink = (
  <LinkButton to="/provider/group-trips" replace variant="secondary">
    العودة إلى رحلاتي
  </LinkButton>
)

export function OfficeGroupTripsPage() {
  const trips = useOfficeTrips()

  const columns: Column<GroupTrip>[] = [
    { header: 'الرحلة', cell: (trip) => <Link to={String(trip.id)}>{trip.title}</Link> },
    { header: 'التاريخ', cell: (trip) => `${trip.start_date} → ${trip.end_date}` },
    { header: 'السعر للشخص', cell: (trip) => `${trip.price} $` },
    { header: 'المسجلون', cell: (trip) => `${trip.registered_persons} / ${trip.capacity}` },
    { header: 'الحالة', cell: (trip) => <GroupTripStatusBadge status={trip.status} /> },
  ]

  return (
    <Page title="رحلاتي الجماعية" info="انشر رحلاتك وتحكّم بفتح التسجيل وإغلاقه." actions={<LinkButton to="new">رحلة جديدة</LinkButton>}>
      <QueryState isPending={trips.isPending} error={trips.error} isEmpty={trips.data?.length === 0} emptyMessage="لم تنشر أي رحلة بعد.">
        <Table columns={columns} rows={trips.data ?? []} rowKey={(trip) => trip.id} />
      </QueryState>
    </Page>
  )
}

export function NewGroupTripPage() {
  const navigate = useNavigate()

  return (
    <Page title="رحلة جماعية جديدة" narrow actions={backLink}>
      <GroupTripForm trip={null} onCancel={() => navigate('/provider/group-trips')} />
    </Page>
  )
}

export function EditGroupTripPage() {
  const navigate = useNavigate()
  const tripId = Number(useParams().tripId)
  const trip = useOfficeTrip(tripId)

  return (
    <Page title="تعديل الرحلة" narrow actions={backLink}>
      <QueryState isPending={trip.isPending} error={trip.error}>
        {trip.data && <GroupTripForm trip={trip.data} onCancel={() => navigate(`/provider/group-trips/${tripId}`)} />}
      </QueryState>
    </Page>
  )
}

export function OfficeGroupTripPage() {
  const tripId = Number(useParams().tripId)
  const trip = useOfficeTrip(tripId)
  const data = trip.data

  return (
    <Page
      title={data?.title ?? 'الرحلة'}
      actions={
        <>
          {data && data.status !== 'cancelled' && !data.has_started && <LinkButton to="edit">تعديل</LinkButton>}
          {backLink}
        </>
      }
    >
      <QueryState isPending={trip.isPending} error={trip.error}>
        {data && (
          <Stack gap={5}>
            {data.status === 'cancelled' && <Alert tone="danger">أُلغيت هذه الرحلة. السبب: {data.cancellation_reason}</Alert>}
            <Card>
              <Stack gap={3}>
                <GroupTripStatusBadge status={data.status} />
                <p>
                  التاريخ: {data.start_date} → {data.end_date}
                </p>
                <p>السعر للشخص: {data.price} $</p>
                <p>
                  المسجلون: {data.registered_persons} من {data.capacity} (المتبقي {data.seats_left})
                </p>
                <TripActions trip={data} />
              </Stack>
            </Card>
            {data.status !== 'cancelled' && <TripImages trip={data} />}
            <TripRegistrants tripId={data.id} />
            <TripBookings trip={data} />
          </Stack>
        )}
      </QueryState>
    </Page>
  )
}
