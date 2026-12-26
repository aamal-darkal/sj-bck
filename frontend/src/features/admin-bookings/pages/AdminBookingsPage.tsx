import { Badge, Button, Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import { useAttentionBookings } from '../hooks/useAttentionBookings'
import { attentionKindLabels, attentionKindTones, type AttentionBooking, type AttentionKind } from '../types'

const kinds = Object.keys(attentionKindLabels) as AttentionKind[]

function formatAge(hours: number): string {
  return hours >= 48 ? `${Math.floor(hours / 24)} يومًا` : `${hours} ساعة`
}

export function AdminBookingsPage() {
  const { query, filters, providerName, goToPage, filterByKind, filterByProvider, clearProvider } = useAttentionBookings()
  const bookings = query.data?.data ?? []
  const counts = query.data?.counts

  const columns: Column<AttentionBooking>[] = [
    { header: 'الخدمة', nowrap: true, cell: (booking) => booking.service.name },
    {
      header: 'المزوّد',
      cell: (booking) => (
        <Button variant="secondary" onClick={() => filterByProvider(booking.provider.id, booking.provider.name)}>
          {booking.provider.name ?? booking.provider.id}
        </Button>
      ),
    },
    {
      header: 'هاتف المزوّد',
      nowrap: true,
      cell: (booking) =>
        booking.provider.phone ? (
          <a href={`tel:${booking.provider.phone.replace(/[^\d+]/g, '')}`} dir="ltr">
            {booking.provider.phone}
          </a>
        ) : (
          '—'
        ),
    },
    {
      header: 'بريد المزوّد',
      nowrap: true,
      cell: (booking) =>
        booking.provider.email ? (
          <a href={`mailto:${booking.provider.email}`} dir="ltr">
            {booking.provider.email}
          </a>
        ) : (
          '—'
        ),
    },
    { header: 'السائح', cell: (booking) => `${booking.customer.name} (${booking.customer.email})` },
    { header: 'التاريخ', nowrap: true, cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
    { header: 'الحالة', cell: (booking) => <BookingStatusBadge status={booking.status} /> },
    { header: 'السبب', cell: (booking) => <Badge tone={attentionKindTones[booking.kind]}>{attentionKindLabels[booking.kind]}</Badge> },
    { header: 'منذ', nowrap: true, cell: (booking) => formatAge(booking.age_hours) },
    { header: 'المرجع', nowrap: true, cell: (booking) => booking.external_reference ?? '—' },
    { header: 'آخر خطأ', cell: (booking) => booking.last_error ?? '—' },
    { header: 'أُنشئ', nowrap: true, cell: (booking) => formatDateTime(booking.created_at) },
  ]

  return (
    <Page
      title="حجوزات تحتاج متابعة"
      info="تابع الحجوزات المتأخرة والمرفوضة وتواصل مع الأطراف. المتأخر هو حجز بقي قيد الإرسال أو بانتظار المزوّد أكثر من 24 ساعة. المرفوض وما تعذّر إرساله، وما ألغاه السائح ولم يُلغَ عند المزوّد، تظهر دائمًا. القائمة للمتابعة فقط، والقرار عند المزوّد."
      actions={
        <SelectField
          label="نوع المتابعة"
          inlineLabel
          placeholder="الكل"
          value={filters.kind}
          onChange={(event) => filterByKind(event.target.value as AttentionKind | '')}
          options={kinds.map((value) => ({ value, label: attentionKindLabels[value] }))}
        />
      }
    >
      <Stack gap={3}>
        {counts && (
          <Stack direction="row" gap={3} align="center">
            {kinds.map((kind) => (
              <Badge key={kind} tone={attentionKindTones[kind]}>
                {attentionKindLabels[kind]}: {counts[kind]}
              </Badge>
            ))}
          </Stack>
        )}
        {filters.providerId && (
          <Stack direction="row" gap={2} align="center">
            <Badge>المزوّد: {providerName ?? filters.providerId}</Badge>
            <Button variant="secondary" onClick={clearProvider}>
              كل المزودين
            </Button>
          </Stack>
        )}
        <QueryState isPending={query.isPending} error={query.error} isEmpty={bookings.length === 0} emptyMessage="لا توجد حجوزات تحتاج متابعة.">
          <Table columns={columns} rows={bookings} rowKey={(booking) => booking.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}
