import { Link } from 'react-router'
import { Badge, RatingSummary, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { statisticsRanges } from '../../admin-stats/types'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import { bookingStatusLabels } from '../../bookings/types'
import { tripTypeLabels } from '../../catalog/types'
import { GroupTripStatusBadge } from '../../group-trips/components/GroupTripStatusBadge'
import { groupTripStatusLabels, type GroupTrip } from '../../group-trips/types'
import { pricingUnitLabels } from '../../services/types'
import type { BookingRecord, PlanRecord, ServiceRecord } from '../types'
import { RecordsPage } from './RecordsPage'

const daysLabels = Object.fromEntries(statisticsRanges.map((days) => [days, `آخر ${days} يومًا`]))

const bookingColumns: Column<BookingRecord>[] = [
  { header: 'الخدمة', cell: (booking) => booking.service.name },
  { header: 'المزوّد', cell: (booking) => booking.provider.name },
  { header: 'السائح', cell: (booking) => booking.customer.name },
  { header: 'التاريخ', nowrap: true, cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
  { header: 'الأشخاص', cell: (booking) => booking.persons },
  { header: 'السعر', nowrap: true, cell: (booking) => `${booking.quoted_price} $` },
  { header: 'الحالة', nowrap: true, cell: (booking) => <BookingStatusBadge status={booking.status} /> },
  { header: 'أُنشئ', nowrap: true, cell: (booking) => formatDateTime(booking.created_at) },
]

export function BookingRecordsPage() {
  return (
    <RecordsPage
      title="كل الحجوزات"
      resource="bookings"
      filters={[
        { name: 'status', label: 'الحالة', options: bookingStatusLabels },
        { name: 'days', label: 'الفترة', options: daysLabels },
      ]}
      columns={bookingColumns}
    />
  )
}

const planColumns: Column<PlanRecord>[] = [
  { header: 'السائح', cell: (plan) => plan.owner.name },
  { header: 'البريد الإلكتروني', cell: (plan) => plan.owner.email },
  { header: 'نوع الرحلة', cell: (plan) => tripTypeLabels[plan.trip_type] },
  { header: 'البداية', nowrap: true, cell: (plan) => plan.start_date },
  { header: 'الأيام', cell: (plan) => plan.duration_days },
  { header: 'المسافرون', cell: (plan) => plan.travellers },
  { header: 'العناصر', cell: (plan) => plan.items_count },
  { header: 'الحجوزات', cell: (plan) => plan.bookings_count },
  { header: 'أُنشئت', nowrap: true, cell: (plan) => formatDateTime(plan.created_at) },
]

export function PlanRecordsPage() {
  return <RecordsPage title="خطط السياح" resource="plans" filters={[{ name: 'trip_type', label: 'نوع الرحلة', options: tripTypeLabels }]} columns={planColumns} />
}

const serviceColumns: Column<ServiceRecord>[] = [
  { header: 'الخدمة', cell: (service) => (service.is_visible ? <Link to={`/services/${service.id}`}>{service.name}</Link> : service.name) },
  { header: 'المزوّد', cell: (service) => service.provider_name },
  { header: 'القالب', cell: (service) => service.template_name },
  { header: 'المحافظة', cell: (service) => service.governorate_name },
  { header: 'السعر', nowrap: true, cell: (service) => `${service.price} $ ${pricingUnitLabels[service.pricing_unit]}` },
  { header: 'التقييم', nowrap: true, cell: (service) => <RatingSummary average={service.avg_rating} count={service.ratings_count} /> },
  { header: 'الظهور', cell: (service) => (service.is_visible ? <Badge tone="success">ظاهرة</Badge> : <Badge tone="warning">مخفية</Badge>) },
]

export function ServiceRecordsPage() {
  return <RecordsPage title="خدمات المزودين" resource="services" filters={[{ name: 'is_visible', label: 'الظهور', options: { 1: 'ظاهرة', 0: 'مخفية' } }]} columns={serviceColumns} />
}

const groupTripColumns: Column<GroupTrip>[] = [
  { header: 'الرحلة', cell: (trip) => <Link to={`/group-trips/${trip.id}`}>{trip.title}</Link> },
  { header: 'المكتب', cell: (trip) => trip.provider?.business_name },
  { header: 'التاريخ', nowrap: true, cell: (trip) => `${trip.start_date} → ${trip.end_date}` },
  { header: 'السعر للشخص', nowrap: true, cell: (trip) => `${trip.price} $` },
  { header: 'المسجلون', nowrap: true, cell: (trip) => `${trip.registered_persons} من ${trip.capacity}` },
  { header: 'الحالة', nowrap: true, cell: (trip) => <GroupTripStatusBadge status={trip.status} /> },
]

export function GroupTripRecordsPage() {
  return <RecordsPage title="كل الرحلات الجماعية" resource="group-trips" filters={[{ name: 'status', label: 'الحالة', options: groupTripStatusLabels }]} columns={groupTripColumns} />
}
