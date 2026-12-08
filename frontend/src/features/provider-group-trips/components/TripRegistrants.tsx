import { QueryState, Table, type Column } from '../../../shared/ui'
import { useRegistrants } from '../hooks/useOfficeGroupTrips'
import type { TripRegistrant } from '../types'

const columns: Column<TripRegistrant>[] = [
  { header: 'الاسم', cell: (registrant) => registrant.name },
  { header: 'الهاتف', cell: (registrant) => registrant.phone ?? '—' },
  { header: 'البريد', cell: (registrant) => registrant.email },
  { header: 'الأشخاص', cell: (registrant) => registrant.persons },
  { header: 'الإجمالي', cell: (registrant) => `${registrant.total_price} $` },
]

export function TripRegistrants({ tripId }: { tripId: number }) {
  const registrants = useRegistrants(tripId)

  return (
    <section aria-label="المسجلون">
      <h2>المسجلون</h2>
      <QueryState isPending={registrants.isPending} error={registrants.error} isEmpty={registrants.data?.length === 0} emptyMessage="لم يسجّل أحد بعد.">
        <Table columns={columns} rows={registrants.data ?? []} rowKey={(registrant) => registrant.id} />
      </QueryState>
    </section>
  )
}
